<?php

namespace Database\Seeders;

use App\Models\PaymentHead;
use App\Models\Project;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $employees = [
            ['Ashish Sadan', 'SL-001', 'manager', 'ashish123'],
            ['Deepak Kumar Roy', 'SL-002', 'manager', 'deepak123'],
            ['Niraj Kumar', 'SL-003', 'manager', 'niraj123'],
            ['Nitesh Mandal', 'SL-004', 'manager', 'nitesh123'],
            ['Pradeep Kumar', 'SL-005', 'manager', 'pradeep123'],
            ['Rahul Raj', 'SL-006', 'manager', 'rahul123'],
            ['Roshan Kumar Ray', 'SL-007', 'manager', 'roshan123'],
            ['Aftab Alam', 'SL-008', 'manager', 'aftab123'],
            ['Admin', 'ADMIN', 'admin', 'admin123'],
        ];

        foreach ($employees as [$name, $code, $role, $password]) {
            User::updateOrCreate(
                ['employee_code' => $code],
                ['name' => $name, 'email' => strtolower($code).'@solarpaydesk.local', 'role' => $role, 'active' => true, 'password' => Hash::make($password)]
            );
        }

        foreach (['BREDA', 'Howrah', 'TPWODL', 'Eastern Railway', 'Avada Design', 'Corporate'] as $project) {
            Project::updateOrCreate(['name' => $project], ['budget' => 0, 'active' => true]);
        }

        foreach (['Transportation & Labour', 'Vendor Service Payment', 'Supply Material', 'Employee Advance', 'Management Cost', 'Govt Department Payment', 'Rental Vehicle', 'Rent Warehouse', 'Others'] as $head) {
            PaymentHead::updateOrCreate(['name' => $head], ['active' => true]);
        }

        foreach ($this->vendors() as $vendor) {
            Vendor::updateOrCreate(['name' => $vendor], ['active' => true]);
        }
    }

    private function vendors(): array
    {
        return array_filter(array_map('trim', explode("\n", <<<'VENDORS'
3a Golden Rays
A And A Media Group
A B G Engineers
A.k Enterprises
A.p Electronics
AA Calibration
AAA Solar Green
Aayush Gautam
ABG Engineer
Abg Engineers
Abhijit Kumar
Abhinandan Yadav
Abhishek Photo State
Aditya Electrical
Aditya Electricals
Aelius Renewable Energy & Innovations Pvt Ltd
AEON Greenmax
Afore New Technology Co Ltd
Agarwal & Goswami Power Pvt Ltd
AK Enterprises
Akash Road Carriers
Akash Transport
Akash Yadav
AKG Plastics
Akshay Fleria
Alpex Solar Ltd.
Alumetrik
Am-it Security Solutions
Ambey Tape Co.
Amit Kumar Verma
Amit Ranjan
Amsquare Technologies
Anand Kumar Karn
Ankita Mahesh Sharma
Anshuman Abhijit Mohanty
Anuj Enterprises
Arc Power Engineers
Arun Kumar Behera
Aruna Kumar Behera
Aryavart Construction & Developers Pvt Ltd
Ascon Engineering Industries
Ashish Ranjan
Ashok Electricals Fabricator
Ashutosh Kumar Mishra
Atul Electric Co.
Awadh Narayan Choudhary
Ayush Kumar Tripathi
Azadwinder Singh
Barsa Enterprises
Battery Planet
Bhagya Shree Roadlines Pvt Ltd
Bharat Solar Power
Bharat Test House Pvt Ltd
Bharti Solar
Bihar Electro
Cable Enterprise
CBC Power Industries Pvt Ltd
Chandra Steel
Choudhary Batteries
Classic Instruments Pvt Ltd
Control Panel Systems
Coronet Engineers Pvt Ltd
Cosmo Electricals
Das Fabricator
Dash and Dots Technology
Delhite Enterprises
Deva Electrical Corporation
Devang Solar (P) Ltd.
DEYE Watthut
dgMarket India (P) Ltd.
Dharam Packaging
Dibyanshi Associates
DS Electrical
E & A Engineering Solutions Pvt Ltd
Ecosi Energy Pvt Ltd
Elcamac Engineers
Ellence Energy LLP
Emp Engineering Works
Eros Resorts And Hotels Pvt Ltd
Evedin Technologies LLP
Faqir Chand Sharma Electric Co.
Fedex Express Transportation
Four Faith
Free Spirits Green Labs Pvt Ltd
Freight Consolidators Madras Pvt Ltd
Greentech Infrastructure
Gupta Enterprises
H R Solar Solution Pvt Ltd
Hare Ram Singh
Hari Om Electrical
Harsh Enterprise
HAWA Packers
Hi Sky Group
Ib Solar
Ilios Technology
Impartation Industrial Solution LLP
IndArka Energy Pvt Ltd
Intel Services
ITorrent Industries
ITS Testing Laboratory
Jai Jagdamba Industries
JJ Industries
Jmd Infinity Links Pvt Ltd
K K Industries
Kapa Power
Kaushik Roadlines
KC Lab Test Laboratory
KD Green Energy
Kees Industries India Pvt Ltd
Krishna Buildtech
Krishnanadan Kumar (Vaishno Roadlines)
Kusum Electric & Traders
Lalsun Energy Power Systems Pvt Ltd
Madhav Enterprise
Manjhi Manpower Pvt Ltd
Manisha Wood Packers
Naresha Enterprises
Natural Power Enterprises
Park Cable
Prix Aluminium
P R Solar Solutions
RP System
Sharda Roadline
Sonic Industrial Sales
Sun Solista
Sunlight Connect
Sunsola Technologies
Trackso
Wheels Eye
VENDORS)));
    }
}
