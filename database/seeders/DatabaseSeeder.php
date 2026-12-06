<?php

namespace Database\Seeders;

use App\Models\AcademicArea;
use App\Models\LegalDocument;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['Ciências Exatas e da Terra', 'Ciências Biológicas', 'Engenharias', 'Ciências da Saúde', 'Ciências Agrárias', 'Ciências Sociais Aplicadas', 'Ciências Humanas', 'Linguística, Letras e Artes', 'Multidisciplinar'] as $i => $name) {
            AcademicArea::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name, 'sort_order' => $i]);
        }
        $documents = [
            'sobre' => ['Sobre o Phronesis', 'Phronesis é uma comunidade acadêmica gratuita para construir conhecimento por meio do diálogo. Estudantes, professores, pesquisadores e profissionais são bem-vindos.

Nossa proposta une comunidades temáticas, debates, notas de estudo, resenhas, referências e classificados de livros físicos usados. A plataforma não certifica credenciais autodeclaradas nem substitui avaliação científica.'],
            'diretrizes' => ['Diretrizes da comunidade', 'Pratique a escuta e a crítica fundamentada. Discorde das ideias com respeito às pessoas.

Não são permitidos assédio, discriminação, ataques pessoais, spam, fraude, exposição de dados privados ou distribuição não autorizada de material protegido. Cite suas fontes e declare limitações de suas contribuições.

Denúncias são confidenciais e analisadas por pessoas. Respostas aceitas não representam validação científica.'],
            'termos' => ['Termos de uso', 'Documento provisório, pendente de revisão jurídica.

O acesso ao MVP é gratuito. Você é responsável pelo conteúdo publicado e por possuir autorização para compartilhá-lo. Não envie livros digitais protegidos sem licença.

O sebo é um serviço de classificados entre usuários. O Phronesis não processa pagamentos, não intermedeia frete e não oferece garantia financeira.

Contas podem receber advertências e suspensão após moderação humana. Para solicitações relativas a direitos e recursos, utilize o canal de contato configurado pelo operador antes da produção.'],
            'privacidade' => ['Política de privacidade', 'Documento provisório, pendente de revisão jurídica e identificação do controlador antes da produção.

Tratamos dados de conta, perfil acadêmico autodeclarado, contribuições, classificados, interações e mensagens para operar a comunidade. E-mail e dados de autenticação não são públicos. Não há telemetria de terceiros.

Você pode controlar a pesquisa do seu perfil, ocultar a cidade, bloquear usuários e exportar seus dados em Configurações. Na exclusão, o perfil é anonimizado e a conta desativada; contribuições publicadas e mensagens são retidas para integridade das discussões. Pedidos de remoção específica devem passar por análise do operador.

Somente participantes podem consultar conversas. Uma mensagem denunciada pode ser vista por administradores no contexto da denúncia e da auditoria. Prazos de retenção, base legal, canal do titular e controlador devem ser definidos antes do lançamento. Não se declara conformidade integral com a LGPD.'],
            'contato' => ['Contato e suporte', 'Para dúvidas, solicitações de privacidade, direitos autorais ou recursos de moderação, utilize o endereço de suporte informado pelo operador.

Em desenvolvimento local, nenhum serviço externo de suporte é presumido. O administrador deve configurar um canal real antes de disponibilizar a plataforma ao público.'],
        ];
        foreach ($documents as $slug => [$title,$body]) {
            LegalDocument::firstOrCreate(['slug' => $slug], ['title' => $title, 'version' => '0.1-provisional', 'body' => $body, 'requires_review' => in_array($slug, ['termos', 'privacidade'])]);
        }
    }
}
