<?php

namespace Database\Seeders;

use App\Models\AcademicArea;
use App\Models\Community;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CourseCommunitySeeder extends Seeder
{
    public function run(): void
    {
        $catalog = json_decode(file_get_contents(database_path('data/course-denominations.json')), true, flags: JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($catalog) {
            $areas = [];
            $courses = collect($catalog['courses'])->sortBy(fn ($course) => Str::lower(Str::ascii($course['name'])))
                ->groupBy(fn ($course) => Str::slug($course['name']))
                ->map(fn ($variants) => $variants->sortBy(fn ($course) => str_starts_with($course['cine'], '01') ? 1 : 0)->first());
            foreach ($courses as $course) {
                $name = Str::title($course['name']);
                $name = preg_replace_callback('/\b(Da|Das|De|Do|Dos|E|Em|Para|Com)\b/u', fn ($match) => mb_strtolower($match[0]), $name);
                $slug = Str::slug($name);

                // Existing names may have a custom slug. Preserve moderation and edits.
                if (Community::where('slug', $slug)->orWhere('name', $name)->exists()) {
                    continue;
                }

                $areaName = $this->academicArea($course['cine']);
                $area = $areas[$areaName] ??= AcademicArea::firstOrCreate(
                    ['slug' => Str::slug($areaName)],
                    ['name' => $areaName],
                );

                Community::create([
                    'slug' => $slug,
                    'name' => $name,
                    'academic_area_id' => $area->id,
                    'description' => 'Espaço para estudantes, professores, pesquisadores e profissionais compartilharem perguntas, leituras e conhecimentos sobre '.$name.'.',
                    'rules' => 'Respeite as pessoas, fundamente seus argumentos e cite as fontes utilizadas. Preserve dados pessoais e direitos autorais.',
                    'active' => true,
                ]);
            }
        });
    }

    private function academicArea(string $cine): string
    {
        // Editorial correspondence to the platform's broad areas, not an official equivalence.
        return match (true) {
            str_starts_with($cine, '051') => 'Ciências Biológicas',
            str_starts_with($cine, '05'), str_starts_with($cine, '06') => 'Ciências Exatas e da Terra',
            str_starts_with($cine, '0731') => 'Ciências Sociais Aplicadas',
            str_starts_with($cine, '07') => 'Engenharias',
            str_starts_with($cine, '08') => 'Ciências Agrárias',
            str_starts_with($cine, '09') => 'Ciências da Saúde',
            str_starts_with($cine, '021'), str_starts_with($cine, '023') => 'Linguística, Letras e Artes',
            str_starts_with($cine, '032'), str_starts_with($cine, '0311'), str_starts_with($cine, '04') => 'Ciências Sociais Aplicadas',
            str_starts_with($cine, '01'), str_starts_with($cine, '02'), str_starts_with($cine, '03') => 'Ciências Humanas',
            default => 'Multidisciplinar',
        };
    }
}
