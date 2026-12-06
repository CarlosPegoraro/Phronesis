<?php

namespace Database\Seeders;

use App\Domains\Publishing\SavePost;
use App\Models\AcademicArea;
use App\Models\Author;
use App\Models\Book;
use App\Models\BookEdition;
use App\Models\BookListing;
use App\Models\Community;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new \RuntimeException('Dados demonstrativos são permitidos apenas em local/testing.');
        }
        $this->call(DatabaseSeeder::class);
        $users = [];
        foreach (['admin' => 'Administrador', 'moderator' => 'Moderador', 'student' => 'Estudante', 'professor' => 'Professora', 'researcher' => 'Pesquisador'] as $key => $label) {
            $user = User::firstOrCreate(['email' => $key.'@phronesis.test'], ['name' => $label.' Demo', 'username' => $key.'_demo', 'password' => Hash::make('Phronesis123!'), 'bio' => 'Perfil fictício para demonstração local.', 'academic_type' => match ($key) {
                'professor' => 'professor','researcher' => 'researcher',default => 'undergraduate'
            }]);
            $user->forceFill(['role' => in_array($key, ['admin', 'moderator']) ? $key : 'member', 'email_verified_at' => now(), 'onboarded_at' => now()])->save();
            $users[$key] = $user;
        }
        $social = AcademicArea::where('slug', 'ciencias-sociais-aplicadas')->firstOrFail();
        $human = AcademicArea::where('slug', 'ciencias-humanas')->firstOrFail();
        $exact = AcademicArea::where('slug', 'ciencias-exatas-e-da-terra')->firstOrFail();
        $engineering = AcademicArea::where('slug', 'engenharias')->firstOrFail();
        $communities = [];
        foreach ([['economia', 'Ciências Econômicas', $social], ['filosofia', 'Filosofia', $human], ['historia', 'História', $human], ['direito', 'Direito', $social], ['administracao', 'Administração', $social], ['computacao', 'Ciências da Computação', $exact], ['engenharias', 'Engenharias', $engineering], ['ciencias-sociais', 'Ciências Sociais', $human]] as [$slug,$name,$area]) {
            $c = Community::where('slug', $slug)->orWhere('name', $name)->first() ?? Community::create(['slug' => $slug, 'name' => $name, 'academic_area_id' => $area->id, 'description' => 'Comunidade de demonstração para perguntas, leituras e reflexões sobre '.$name.'.', 'rules' => 'Respeite as pessoas, cite fontes e contribua com argumentos.']);
            if ($c->canonical_community_id !== null) {
                $c = Community::findOrFail($c->canonical_community_id);
            }
            foreach ($users as $user) {
                $user->communities()->syncWithoutDetaching([$c->id]);
            }$communities[$slug] = $c;
        }
        $communities['economia']->moderators()->syncWithoutDetaching([$users['moderator']->id]);
        $subjects = [
            ['Inflação: como distinguir causas e sintomas?', 'discussion', 'economia', 'Uma variação de preços pode refletir oferta, demanda e expectativas. Como diferenciar esses mecanismos na análise de um período?'],
            ['Política monetária: canais de transmissão', 'study_note', 'economia', 'A taxa básica influencia crédito, expectativas e decisões de consumo e investimento. Os efeitos dependem do horizonte temporal e das condições da economia.'],
            ['Elasticidade-preço da demanda: um exemplo', 'study_note', 'economia', 'A elasticidade compara variações percentuais da quantidade demandada e do preço. Se o preço aumenta 10% e a quantidade cai 15%, a elasticidade aproximada é -1,5.'],
            ['Ética aristotélica e sabedoria prática', 'review', 'filosofia', 'A reflexão sobre virtudes relaciona deliberação, hábito e ação. Como compreender a prudência diante de decisões concretas? Esta é uma resenha original introdutória, sem reprodução de obra.'],
            ['Inteligência artificial e responsabilidade acadêmica', 'discussion', 'computacao', 'A confiabilidade de um resultado exige avaliar dados, método e limitações. Quais práticas tornam o uso de ferramentas computacionais mais transparente?'],
            ['História econômica brasileira: perguntas para pesquisa', 'reference_share', 'historia', 'Uma investigação pode relacionar séries históricas, fontes institucionais e interpretações historiográficas. É preciso reconhecer mudanças nas definições estatísticas.'],
            ['Métodos de pesquisa: da pergunta ao desenho', 'study_note', 'ciencias-sociais', 'Uma pergunta clara orienta a escolha de fontes, amostra e método. Registre hipóteses, critérios de inclusão e limitações antes de coletar dados.'],
        ];
        foreach ($subjects as $i => [$title,$type,$slug,$body]) {
            if (Post::where('title', $title)->exists()) {
                continue;
            }
            $community = $communities[$slug];
            app(SavePost::class)->execute(['title' => $title, 'type' => $type, 'summary' => $body, 'content' => ['type' => 'doc', 'content' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => $body]]]]], 'academic_area_id' => $community->academic_area_id, 'community_id' => $community->id, 'visibility' => 'public', 'status' => 'published', 'tags' => [$slug], 'references' => []], $users[$i % 2 ? 'professor' : 'researcher']->id);
        }
        $book = Book::firstOrCreate(['slug' => 'introducao-a-economia-demo'], ['title' => 'Introdução à economia — exemplar demonstrativo', 'description' => 'Registro bibliográfico fictício para testar o catálogo e o sebo.', 'academic_area_id' => $social->id]);
        $author = Author::firstOrCreate(['name' => 'Autor demonstrativo']);
        $book->authors()->syncWithoutDetaching([$author->id]);
        $edition = BookEdition::firstOrCreate(['book_id' => $book->id, 'publisher' => 'Editora de demonstração', 'year' => 2024]);
        BookListing::firstOrCreate(['slug' => 'introducao-economia-exemplar-demo'], ['user_id' => $users['student']->id, 'book_id' => $book->id, 'book_edition_id' => $edition->id, 'description' => 'Anúncio fictício de demonstração. Exemplar ilustrativo em bom estado, sem oferta comercial real.', 'price_cents' => 4500, 'condition' => 'good', 'city' => 'São Paulo', 'state' => 'SP', 'pickup' => true, 'shipping' => true, 'status' => 'active']);
    }
}
