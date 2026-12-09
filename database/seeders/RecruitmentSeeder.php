<?php

namespace Database\Seeders;

use App\Models\Candidate;
use App\Models\Department;
use App\Models\Interview;
use App\Models\JobApplication;
use App\Models\JobCategory;
use App\Models\JobPosting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class RecruitmentSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['Engineering', 'Careers in software engineering, platform and quality.'],
            ['Design', 'Product design, UX research and brand design.'],
            ['Human Resources', 'People operations and talent acquisition.'],
            ['Finance', 'Accounting, payroll and financial planning.'],
            ['Marketing', 'Brand, growth and demand generation.'],
            ['Customer Support', 'Customer success and technical support.'],
        ];

        $catModels = [];
        foreach ($categories as [$name, $description]) {
            $catModels[$name] = JobCategory::updateOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'description' => $description, 'is_active' => true]
            );
        }

        $admin = User::where('email', 'admin@atlashr.test')->first();
        $depts = Department::pluck('id', 'code');

        $jobsData = [
            [
                'title' => 'Senior Laravel Developer', 'category' => 'Engineering', 'dept' => 'ENG',
                'type' => 'full_time', 'location' => 'San Francisco HQ', 'mode' => 'hybrid',
                'exp_min' => 5, 'exp_max' => 9, 'salary_min' => 6500, 'salary_max' => 8500,
                'vacancies' => 2, 'status' => 'open', 'posted' => '2026-11-18', 'closing' => '2027-01-15',
                'description' => 'We are looking for a Senior Laravel Developer to design and build robust HR and workforce products used by thousands of employees. You will own features end-to-end, mentor engineers and shape our engineering standards.',
                'requirements' => "5+ years of professional PHP experience\nDeep knowledge of Laravel and MySQL\nExperience with REST APIs and queued jobs\nStrong testing discipline (PHPUnit)\nExcellent communication skills",
                'responsibilities' => "Architect and deliver new product modules\nReview code and mentor mid-level engineers\nImprove performance and reliability of core services\nCollaborate with product and design",
            ],
            [
                'title' => 'Product Designer', 'category' => 'Design', 'dept' => 'ENG',
                'type' => 'full_time', 'location' => 'Remote', 'mode' => 'remote',
                'exp_min' => 3, 'exp_max' => 6, 'salary_min' => 4500, 'salary_max' => 6000,
                'vacancies' => 1, 'status' => 'open', 'posted' => '2026-11-25', 'closing' => '2027-01-20',
                'description' => 'Join our product design team to craft delightful, accessible enterprise experiences. You will turn complex HR workflows into simple, human interfaces.',
                'requirements' => "3+ years designing SaaS products\nStrong portfolio of shipped work\nProficiency with Figma and design systems\nUnderstanding of accessibility standards",
                'responsibilities' => "Lead design for core HR modules\nRun discovery and usability research\nMaintain and evolve the design system\nPartner closely with engineering",
            ],
            [
                'title' => 'HR Business Partner', 'category' => 'Human Resources', 'dept' => 'HR',
                'type' => 'full_time', 'location' => 'San Francisco HQ', 'mode' => 'hybrid',
                'exp_min' => 4, 'exp_max' => 8, 'salary_min' => 5200, 'salary_max' => 6800,
                'vacancies' => 1, 'status' => 'open', 'posted' => '2026-12-01', 'closing' => '2027-01-31',
                'description' => 'Partner with department leaders to build high-performing teams, coach managers and drive our people strategy across the organization.',
                'requirements' => "4+ years in HR business partnering\nStrong knowledge of employment practices\nExcellent coaching and influencing skills",
                'responsibilities' => "Coach managers on performance and development\nLead org design and workforce planning\nSupport employee relations cases\nDrive engagement initiatives",
            ],
            [
                'title' => 'Financial Analyst', 'category' => 'Finance', 'dept' => 'FIN',
                'type' => 'full_time', 'location' => 'San Francisco HQ', 'mode' => 'onsite',
                'exp_min' => 2, 'exp_max' => 5, 'salary_min' => 4200, 'salary_max' => 5600,
                'vacancies' => 1, 'status' => 'open', 'posted' => '2026-12-03', 'closing' => '2027-01-10',
                'description' => 'Support financial planning, payroll analytics and management reporting for a fast-growing HR technology company.',
                'requirements' => "Degree in finance or accounting\nAdvanced Excel and financial modelling\nExperience with payroll or HR data is a plus",
                'responsibilities' => "Build monthly management reports\nAnalyse payroll and headcount costs\nSupport budgeting and forecasting\nImprove finance processes",
            ],
            [
                'title' => 'Digital Marketing Manager', 'category' => 'Marketing', 'dept' => 'SAL',
                'type' => 'full_time', 'location' => 'Remote', 'mode' => 'remote',
                'exp_min' => 4, 'exp_max' => 7, 'salary_min' => 4800, 'salary_max' => 6200,
                'vacancies' => 1, 'status' => 'open', 'posted' => '2026-11-30', 'closing' => '2027-01-25',
                'description' => 'Own our digital demand generation strategy across paid, organic and lifecycle channels to grow qualified pipeline.',
                'requirements' => "4+ years in digital marketing\nHands-on with SEO, SEM and marketing automation\nStrong analytics mindset",
                'responsibilities' => "Plan and execute campaigns\nManage agency partners\nReport on pipeline contribution\nOptimise conversion funnels",
            ],
            [
                'title' => 'Customer Support Lead', 'category' => 'Customer Support', 'dept' => 'CS',
                'type' => 'full_time', 'location' => 'San Francisco HQ', 'mode' => 'hybrid',
                'exp_min' => 3, 'exp_max' => 6, 'salary_min' => 4000, 'salary_max' => 5200,
                'vacancies' => 1, 'status' => 'closed', 'posted' => '2026-10-01', 'closing' => '2026-11-15',
                'description' => 'Lead our customer support team, define service standards and ensure every customer interaction is exceptional.',
                'requirements' => "3+ years leading support teams\nExperience with helpdesk platforms\nData-driven approach to service quality",
                'responsibilities' => "Coach and develop support specialists\nOwn SLAs and customer satisfaction\nBuild knowledge base content\nEscalate product issues",
            ],
        ];

        $jobModels = [];
        foreach ($jobsData as $data) {
            $job = JobPosting::updateOrCreate(
                ['slug' => Str::slug($data['title'])],
                [
                    'title' => $data['title'],
                    'job_category_id' => $catModels[$data['category']]->id,
                    'department_id' => $depts[$data['dept']] ?? null,
                    'employment_type' => $data['type'],
                    'location' => $data['location'],
                    'work_mode' => $data['mode'],
                    'experience_min' => $data['exp_min'],
                    'experience_max' => $data['exp_max'],
                    'salary_min' => $data['salary_min'],
                    'salary_max' => $data['salary_max'],
                    'vacancies' => $data['vacancies'],
                    'description' => $data['description'],
                    'requirements' => $data['requirements'],
                    'responsibilities' => $data['responsibilities'],
                    'status' => $data['status'],
                    'posted_date' => $data['posted'],
                    'closing_date' => $data['closing'],
                    'created_by' => $admin?->id,
                ]
            );
            $jobModels[$data['title']] = $job;
        }

        $candidates = [
            ['Aisha', 'Khan', 'Senior Laravel Developer', 'shortlisted', 6, 'Brightline Labs', 8200, 'Applied'],
            ['Marcus', 'Lee', 'Senior Laravel Developer', 'interview', 7, 'Northwind Corp', 9000, 'LinkedIn'],
            ['Elena', 'Petrova', 'Senior Laravel Developer', 'applied', 5, 'Vertex Digital', 7800, 'Referral'],
            ['David', 'Park', 'Senior Laravel Developer', 'rejected', 4, 'Summit Group', 7500, 'Job board'],
            ['Zoe', 'Turner', 'Product Designer', 'shortlisted', 5, 'Studio Nine', 6000, 'Dribbble'],
            ['Ravi', 'Kapoor', 'Product Designer', 'interview', 6, 'Pixel & Co', 6400, 'LinkedIn'],
            ['Hannah', 'Miller', 'Product Designer', 'applied', 3, 'Freelance', 5200, 'Website'],
            ['Samuel', 'Adeyemi', 'HR Business Partner', 'selected', 7, 'PeopleWorks', 7000, 'Referral'],
            ['Laura', 'Martinez', 'HR Business Partner', 'shortlisted', 5, 'TalentBridge', 6500, 'LinkedIn'],
            ['Kevin', 'Zhang', 'HR Business Partner', 'applied', 4, 'HR Collective', 6000, 'Job board'],
            ['Nina', 'Patel', 'Financial Analyst', 'interview', 4, 'Ledgerline', 5600, 'LinkedIn'],
            ['Omar', 'Farouk', 'Financial Analyst', 'applied', 3, 'CapitalOne Partners', 5000, 'Website'],
            ['Grace', 'Kim', 'Digital Marketing Manager', 'shortlisted', 6, 'GrowthHaus', 6200, 'Referral'],
            ['Peter', 'Novak', 'Digital Marketing Manager', 'rejected', 4, 'AdVantage', 5800, 'Job board'],
            ['Yara', 'Haddad', 'Digital Marketing Manager', 'applied', 5, 'Brandly', 6000, 'LinkedIn'],
            ['Chris', 'Taylor', 'Customer Support Lead', 'hired', 5, 'HelpDesk Pro', 5200, 'Referral'],
            ['Megan', 'Foster', 'Customer Support Lead', 'rejected', 3, 'Supportly', 4800, 'Job board'],
            ['Adam', 'Wright', 'Customer Support Lead', 'applied', 4, 'ServiceFirst', 4900, 'Website'],
        ];

        $applicationNo = 1;
        $applicationModels = [];

        foreach ($candidates as $i => [$first, $last, $jobTitle, $status, $exp, $company, $expected, $source]) {
            $email = strtolower($first.'.'.$last).'@example.test';

            $candidate = Candidate::updateOrCreate(
                ['email' => $email],
                [
                    'first_name' => $first,
                    'last_name' => $last,
                    'phone' => '+1 (555) '.str_pad((string) (700 + $i), 3, '0', STR_PAD_LEFT).'-'.str_pad((string) (3100 + $i * 7), 4, '0', STR_PAD_LEFT),
                    'address' => (200 + $i * 3).' Pine Street, San Francisco, CA',
                    'gender' => $i % 2 === 0 ? 'female' : 'male',
                    'date_of_birth' => now()->setDate(1988 + ($i % 8), (($i * 4) % 12) + 1, (($i * 5) % 26) + 1)->toDateString(),
                    'current_company' => $company,
                    'current_designation' => $jobTitle,
                    'experience_years' => $exp,
                    'expected_salary' => $expected,
                    'notice_period' => ['2 weeks', '30 days', 'Immediate', '60 days'][$i % 4],
                    'skills' => 'Laravel, PHP, MySQL, problem solving, communication',
                    'source' => $source,
                    'linkedin_url' => 'https://www.linkedin.com/in/'.Str::slug($first.'-'.$last),
                    'notes' => 'Candidate sourced through '.$source.'.',
                ]
            );

            $job = $jobModels[$jobTitle];
            $application = JobApplication::updateOrCreate(
                ['application_no' => 'APP-2026-'.str_pad((string) $applicationNo, 4, '0', STR_PAD_LEFT)],
                [
                    'job_posting_id' => $job->id,
                    'candidate_id' => $candidate->id,
                    'status' => $status,
                    'rating' => in_array($status, ['shortlisted', 'interview', 'selected', 'hired'], true) ? 3 + ($i % 3) : null,
                    'cover_letter' => 'I am excited about the '.$jobTitle.' opportunity and believe my experience at '.$company.' makes me a strong fit for the team.',
                    'reviewed_by' => in_array($status, ['applied'], true) ? null : $admin?->id,
                    'status_changed_at' => now()->subDays(10 - ($i % 8)),
                ]
            );

            $applicationModels[$first.' '.$last] = $application;
            $applicationNo++;
        }

        $interviews = [
            ['Marcus Lee', 'Technical Interview', 'video', '2026-12-12 10:00:00', 60, 'scheduled', null, null, null],
            ['Aisha Khan', 'HR Screening', 'video', '2026-12-15 14:00:00', 30, 'scheduled', null, null, null],
            ['Ravi Kapoor', 'Portfolio Review', 'in_person', '2026-12-05 11:00:00', 60, 'completed', 4, 'hire', 'Strong portfolio with thoughtful enterprise UX work. Excellent communication.'],
            ['Nina Patel', 'Finance Case Study', 'in_person', '2026-12-11 15:30:00', 45, 'scheduled', null, null, null],
            ['Grace Kim', 'Marketing Strategy', 'video', '2026-12-04 16:00:00', 45, 'completed', 4, 'hire', 'Solid demand generation experience and a clear, data-driven approach.'],
            ['Chris Taylor', 'Final Panel', 'in_person', '2026-11-10 10:00:00', 60, 'completed', 5, 'hire', 'Outstanding leadership and customer empathy. Recommended for hire.'],
        ];

        foreach ($interviews as [$candidateName, $round, $type, $when, $duration, $status, $rating, $recommendation, $feedback]) {
            $application = $applicationModels[$candidateName] ?? null;
            if (! $application) {
                continue;
            }

            Interview::create([
                'job_application_id' => $application->id,
                'round' => $round,
                'type' => $type,
                'scheduled_at' => $when,
                'duration_minutes' => $duration,
                'location' => $type === 'in_person' ? 'Meeting Room A, San Francisco HQ' : null,
                'meeting_link' => $type === 'video' ? 'https://meet.atlashr.test/'.Str::slug($candidateName) : null,
                'interviewer_id' => $admin?->id,
                'status' => $status,
                'feedback' => $feedback,
                'rating' => $rating,
                'recommendation' => $recommendation,
            ]);
        }
    }
}
