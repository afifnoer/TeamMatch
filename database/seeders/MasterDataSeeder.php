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
            // Backend
            ['name' => 'Laravel', 'category' => 'Backend'],
            ['name' => 'PHP', 'category' => 'Backend'],
            ['name' => 'Node.js', 'category' => 'Backend'],
            ['name' => 'PostgreSQL', 'category' => 'Backend'],
            ['name' => 'REST API', 'category' => 'Backend'],
            ['name' => 'Go', 'category' => 'Backend'],

            // Frontend
            ['name' => 'React', 'category' => 'Frontend'],
            ['name' => 'Vue.js', 'category' => 'Frontend'],
            ['name' => 'Tailwind CSS', 'category' => 'Frontend'],
            ['name' => 'TypeScript', 'category' => 'Frontend'],
            ['name' => 'Next.js', 'category' => 'Frontend'],

            // Data & AI
            ['name' => 'Python', 'category' => 'Data & AI'],
            ['name' => 'Machine Learning', 'category' => 'Data & AI'],
            ['name' => 'Data Science', 'category' => 'Data & AI'],
            ['name' => 'Computer Vision', 'category' => 'Data & AI'],
            ['name' => 'NLP', 'category' => 'Data & AI'],

            // UI/UX
            ['name' => 'Figma', 'category' => 'UI/UX'],
            ['name' => 'UI/UX Research', 'category' => 'UI/UX'],
            ['name' => 'Design System', 'category' => 'UI/UX'],

            // Mobile
            ['name' => 'Flutter', 'category' => 'Mobile'],
            ['name' => 'Kotlin', 'category' => 'Mobile'],
            ['name' => 'React Native', 'category' => 'Mobile'],

            // DevOps & Cloud
            ['name' => 'Docker', 'category' => 'DevOps & Cloud'],
            ['name' => 'Linux & CI/CD', 'category' => 'DevOps & Cloud'],
            ['name' => 'Cloud Architecture', 'category' => 'DevOps & Cloud'],

            // IoT & Security
            ['name' => 'Arduino & ESP32', 'category' => 'IoT & Security'],
            ['name' => 'Cybersecurity', 'category' => 'IoT & Security'],

            // Bisnis & Riset
            ['name' => 'Business Analysis', 'category' => 'Bisnis & Riset'],
            ['name' => 'Scientific Writing', 'category' => 'Bisnis & Riset'],
            ['name' => 'Public Speaking', 'category' => 'Bisnis & Riset'],
        ];

        foreach ($skills as $item) {
            $skill = Skill::query()->firstOrCreate(
                ['name' => $item['name']],
                ['category' => $item['category']]
            );

            if ($skill->category !== $item['category']) {
                $skill->update(['category' => $item['category']]);
            }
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
            'Smart Agriculture',
            'Sustainability & GreenTech',
            'Game & Multimedia',
        ];

        foreach ($interests as $interestName) {
            Interest::query()->firstOrCreate(['name' => $interestName]);
        }
    }
}
