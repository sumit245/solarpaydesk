<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMasterDataRequest;
use App\Models\PaymentHead;
use App\Models\Project;
use App\Models\Rental;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorPurchaseOrder;
use App\Models\WorkOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use ZipArchive;

class MasterDataController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->isAdmin(), 403);

        $tabs = ['payees', 'employees', 'projects', 'workorders', 'heads', 'rentals'];
        $activeTab = in_array($request->query('tab'), $tabs, true) ? $request->query('tab') : 'payees';
        $allVendors = Vendor::with('purchaseOrders.project')->orderBy('name')->get();
        $selectedVendor = $request->integer('vendor_id')
            ? Vendor::with('purchaseOrders.project')->find($request->integer('vendor_id'))
            : null;

        return view('master.index', [
            'activeTab' => $activeTab,
            'projects' => Project::orderBy('name')->get(),
            'vendors' => $allVendors,
            'paginatedVendors' => Vendor::with('purchaseOrders.project')->orderBy('name')->paginate(25)->withQueryString(),
            'selectedVendor' => $selectedVendor,
            'employees' => User::orderBy('name')->get(),
            'heads' => PaymentHead::orderBy('name')->get(),
            'workOrders' => WorkOrder::with('project')->orderBy('wo_number')->get(),
            'rentals' => Rental::with(['paymentHead', 'project'])->latest()->get(),
            'pos' => VendorPurchaseOrder::with(['vendor', 'project'])->latest()->limit(50)->get(),
        ]);
    }

    public function store(StoreMasterDataRequest $request, string $type): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);
        $data = $request->validated();

        match ($type) {
            'projects' => Project::create(['name' => $data['name'], 'budget' => $data['budget'] ?? 0]),
            'vendors' => Vendor::create(['name' => $data['name'], 'code' => $data['code'] ?? null]),
            'heads' => PaymentHead::create(['name' => $data['name']]),
            'employees' => User::create([
                'name' => $data['name'],
                'email' => $data['email'] ?? null,
                'employee_code' => $data['employee_code'],
                'password' => $data['password'],
                'role' => $data['role'],
                'active' => true,
            ]),
            'work-orders' => WorkOrder::create($data),
            'rentals' => Rental::create($data),
            'vendor-pos' => VendorPurchaseOrder::create($data),
            default => abort(404),
        };

        return back()->with('status', 'Master data saved.');
    }

    public function updateVendor(Request $request, Vendor $vendor): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('vendors', 'name')->ignore($vendor->id)],
            'code' => ['nullable', 'string', 'max:255'],
        ]);

        $vendor->update($data);

        return redirect()
            ->route('master.index', ['tab' => 'payees', 'vendor_id' => $vendor->id])
            ->with('status', 'Vendor updated.');
    }

    public function destroyVendor(Request $request, Vendor $vendor): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $vendor->delete();

        return redirect()
            ->route('master.index', ['tab' => 'payees'])
            ->with('status', 'Vendor deleted.');
    }

    public function updateEmployee(Request $request, User $employee): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'employee_code' => ['required', 'string', 'max:255', Rule::unique('users', 'employee_code')->ignore($employee->id)],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($employee->id)],
            'password' => ['nullable', 'string', 'min:6'],
            'role' => ['required', Rule::in(['manager', 'admin'])],
            'active' => ['nullable', 'boolean'],
        ]);

        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }
        $data['active'] = $request->boolean('active');

        $employee->update($data);

        return redirect()
            ->route('master.index', ['tab' => 'employees'])
            ->with('status', 'Employee updated.');
    }

    public function destroyEmployee(Request $request, User $employee): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        if ($request->user()->is($employee)) {
            return redirect()
                ->route('master.index', ['tab' => 'employees'])
                ->with('error', 'You cannot delete your own user account.');
        }

        $employee->delete();

        return redirect()
            ->route('master.index', ['tab' => 'employees'])
            ->with('status', 'Employee deleted.');
    }

    public function updateVendorPo(Request $request, VendorPurchaseOrder $vendorPurchaseOrder): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $data = $request->validate([
            'project_id' => ['nullable', 'exists:projects,id'],
            'po_number' => ['nullable', 'string', 'max:255'],
            'so_number' => ['nullable', 'string', 'max:255'],
            'po_value' => ['required', 'numeric', 'min:0'],
            'gst_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'status' => ['required', Rule::in(['Active', 'Closed'])],
        ]);

        $vendorPurchaseOrder->update($data);

        return redirect()
            ->route('master.index', ['tab' => 'payees', 'vendor_id' => $vendorPurchaseOrder->vendor_id])
            ->with('status', 'Vendor PO updated.');
    }

    public function destroyVendorPo(Request $request, VendorPurchaseOrder $vendorPurchaseOrder): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $vendorId = $vendorPurchaseOrder->vendor_id;
        $vendorPurchaseOrder->delete();

        return redirect()
            ->route('master.index', ['tab' => 'payees', 'vendor_id' => $vendorId])
            ->with('status', 'Vendor PO deleted.');
    }

    public function import(Request $request, string $type): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);
        abort_unless($type === 'vendors', 404);

        $validated = $request->validate([
            'bulk_text' => ['nullable', 'string'],
            'bulk_file' => ['nullable', 'file', 'max:5120', 'mimes:csv,txt,xlsx,xls'],
        ]);

        $rows = $this->rowsFromText($validated['bulk_text'] ?? '');
        if ($request->hasFile('bulk_file')) {
            $rows = [...$rows, ...$this->rowsFromFile($request->file('bulk_file')->getRealPath(), $request->file('bulk_file')->getClientOriginalExtension())];
        }

        $created = 0;
        $skipped = 0;
        $errors = [];

        DB::transaction(function () use ($rows, &$created, &$skipped, &$errors): void {
            foreach ($rows as $index => $row) {
                $name = trim((string) ($row[0] ?? ''));
                $code = trim((string) ($row[1] ?? ''));

                if ($index === 0 && in_array(Str::lower($name), ['vendor', 'vendor name', 'payee', 'payee name', 'name'], true)) {
                    continue;
                }
                if ($name === '') {
                    $skipped++;
                    continue;
                }
                if (Vendor::whereRaw('lower(name) = ?', [Str::lower($name)])->exists()) {
                    $skipped++;
                    continue;
                }

                try {
                    Vendor::create(['name' => $name, 'code' => $code ?: null]);
                    $created++;
                } catch (\Throwable $exception) {
                    $errors[] = 'Row '.($index + 1).': '.$exception->getMessage();
                }
            }
        });

        $message = "Imported {$created} vendor(s).";
        if ($skipped > 0) {
            $message .= " Skipped {$skipped} blank/duplicate row(s).";
        }
        if ($errors !== []) {
            $message .= ' '.implode(' ', array_slice($errors, 0, 3));
        }

        return redirect()->route('master.index', ['tab' => 'payees'])->with($errors === [] ? 'status' : 'error', $message);
    }

    private function rowsFromText(string $text): array
    {
        return collect(preg_split('/\R/', $text) ?: [])
            ->map(fn (string $line) => str_getcsv($line))
            ->filter(fn (array $row) => collect($row)->filter(fn ($cell) => trim((string) $cell) !== '')->isNotEmpty())
            ->values()
            ->all();
    }

    private function rowsFromFile(string $path, string $extension): array
    {
        return match (Str::lower($extension)) {
            'csv', 'txt' => $this->rowsFromText((string) file_get_contents($path)),
            'xlsx', 'xls' => $this->rowsFromXlsx($path),
            default => [],
        };
    }

    private function rowsFromXlsx(string $path): array
    {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            return [];
        }

        $sharedStrings = [];
        $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($sharedXml !== false) {
            $shared = simplexml_load_string($sharedXml);
            foreach ($shared->si ?? [] as $item) {
                $sharedStrings[] = (string) ($item->t ?? $item->r->t ?? '');
            }
        }

        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        if ($sheetXml === false) {
            return [];
        }

        $sheet = simplexml_load_string($sheetXml);
        $rows = [];
        foreach ($sheet->sheetData->row ?? [] as $row) {
            $cells = [];
            foreach ($row->c as $cell) {
                $value = (string) $cell->v;
                if ((string) $cell['t'] === 's') {
                    $value = $sharedStrings[(int) $value] ?? '';
                }
                $cells[] = $value;
            }
            $rows[] = $cells;
        }

        return $rows;
    }
}
