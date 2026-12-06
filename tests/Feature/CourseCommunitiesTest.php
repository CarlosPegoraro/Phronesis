<?php

use App\Models\AcademicArea;
use App\Models\Community;
use Database\Seeders\CourseCommunitySeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
    $this->seed(DatabaseSeeder::class);
});

test('course catalog seeds all normalized denominations once and preserves existing communities', function () {
    $existing = Community::factory()->create([
        'name' => 'Administração', 'slug' => 'administracao-geral', 'description' => 'Descrição revisada.',
        'rules' => 'Regras revisadas.', 'active' => false,
    ]);
    $this->seed(CourseCommunitySeeder::class);
    $snapshot = json_decode(file_get_contents(database_path('data/course-denominations.json')), true, flags: JSON_THROW_ON_ERROR);
    $slugs = collect($snapshot['courses'])->map(fn ($course) => Str::slug($course['name']))->unique();
    expect(Community::count())->toBe($slugs->count());
    $this->seed(CourseCommunitySeeder::class);
    expect(Community::count())->toBe($slugs->count());
    expect($existing->fresh())->description->toBe('Descrição revisada.')
        ->rules->toBe('Regras revisadas.')
        ->slug->toBe('administracao-geral');
    expect((bool) $existing->fresh()->active)->toBeFalse();
    foreach (['Medicina', 'Direito', 'Engenharia Civil', 'Análise e Desenvolvimento de Sistemas', 'Pedagogia'] as $name) {
        expect(Community::where('name', $name)->exists())->toBeTrue();
    }
    expect(Community::where('name', 'Medicina')->firstOrFail()->area->slug)->toBe('ciencias-da-saude');
    expect(Community::where('name', 'Direito')->firstOrFail()->area->slug)->toBe('ciencias-sociais-aplicadas');
});

test('community listing sorts accented names and paginates while preserving filters', function () {
    $area = AcademicArea::firstOrFail();
    foreach (array_reverse(['Álgebra', 'Análise', 'Árvore aplicada', 'Biologia', 'Botânica', 'Ciência', 'Direito aplicado', 'Ecologia', 'Física', 'Geografia', 'História', 'Letras', 'Matemática', 'Química']) as $name) {
        Community::factory()->create(['name' => $name, 'academic_area_id' => $area->id, 'description' => 'Comunidade para estudos.']);
    }
    Community::factory()->create(['name' => 'Abacate', 'active' => false, 'academic_area_id' => $area->id]);
    Community::factory()->create(['name' => 'Abelha', 'academic_area_id' => AcademicArea::where('id', '!=', $area->id)->firstOrFail()->id]);

    $query = '/comunidades?area='.$area->id.'&q=a&per_page=12';
    $this->get($query)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Communities')->where('communities.total', 14)->has('communities.data', 12)
        ->where('communities.data.0.name', 'Álgebra')->where('communities.data.1.name', 'Análise')
        ->where('communities.data.2.name', 'Árvore aplicada')->where('communities.last_page', 2)
        ->where('communities.next_page_url', fn ($url) => str_contains($url, 'area='.$area->id) && str_contains($url, 'q=a') && str_contains($url, 'per_page=12') && str_contains($url, 'page=2')));
    $this->get($query.'&page=2')->assertInertia(fn (Assert $page) => $page
        ->has('communities.data', 2)->where('communities.data.0.name', 'Matemática')
        ->where('communities.data.1.name', 'Química')->where('communities.from', 13));
    $this->get('/comunidades?area='.$area->id.'&per_page=24')->assertInertia(fn (Assert $page) => $page
        ->has('communities.data', 14)->where('communities.last_page', 1));
    $this->get('/comunidades?q=inexistente')->assertInertia(fn (Assert $page) => $page
        ->has('communities.data', 0)->where('communities.total', 0));
    $this->get('/comunidades?q=analise')->assertInertia(fn (Assert $page) => $page
        ->has('communities.data', 1)->where('communities.data.0.name', 'Análise'));
});

test('community ordering follows renamed names and validates page size', function () {
    $community = Community::factory()->create(['name' => 'Zoologia']);
    $community->update(['name' => 'Álgebra']);
    expect($community->fresh()->sort_name)->toBe('algebra');
    foreach (['per_page=99999', 'per_page[]=12', 'q[]=texto', 'area[]=1'] as $query) {
        $this->getJson('/comunidades?'.$query)->assertUnprocessable();
    }
});
