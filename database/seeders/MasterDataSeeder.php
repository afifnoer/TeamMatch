<?php

namespace Database\Seeders;

use App\Models\Interest;
use App\Models\Skill;
use Illuminate\Database\Seeder;

class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        $skills = [
            ['name' => 'Laravel', 'category' => 'Backend'],
            ['name' => 'PHP', 'category' => 'Backend'],
            ['name' => 'Node.js', 'category' => 'Backend'],
            ['name' => 'PostgreSQL', 'category' => 'Backend'],
            ['name' => 'REST API', 'category' => 'Backend'],
            ['name' => 'React', 'category' => 'Frontend'],
            ['name' => 'Vue.js', 'category' => 'Frontend'],
            ['name' => 'Tailwind CSS', 'category' => 'Frontend'],
            ['name' => 'TypeScript', 'category' => 'Frontend'],
            ['name' => 'Python', 'category' => 'Data & AI'],
            ['name' => 'Machine Learning', 'category' => 'Data & AI'],
            ['name' => 'Data Science', 'category' => 'Data & AI'],
            ['name' => 'Computer Vision', 'category' => 'Data & AI'],
            ['name' => 'Figma', 'category' => 'UI/UX'],
            ['name' => 'UI/UX Research', 'category' => 'UI/UX'],
            ['name' => 'Flutter', 'category' => 'Mobile'],
            ['name' => 'Kotlin', 'category' => 'Mobile'],
            ['name' => 'Docker', 'category' => 'DevOps & Cloud'],
            ['name' => 'Business Analysis', 'category' => 'Bisnis & Riset'],
            ['name' => 'Scientific Writing', 'category' => 'Bisnis & Riset'],
        ];

        foreach ($skills as $skill) {
            Skill::query()->updateOrCreate(
                ['name' => $skill['name']],
                ['category' => $skill['category']]
            );
        }

        $interests = [
            'Artificial Intelligence',
            'Software Engineering',
            'Web Development',
            'Mobile Development',
            'UI/UX Design',
            'Data Science',
            'Cybersecurity',
            'Internet of Things',
            'EdTech',
            'FinTech',
            'HealthTech',
            'Business & Startup',
        ];

        foreach ($interests as $interestName) {
            Interest::query()->firstOrCreate(['name' => $interestName]);
        }
    }
}
