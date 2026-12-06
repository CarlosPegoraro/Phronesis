<?php

namespace App\Console\Commands;

use App\Domains\Community\ReviewCommunityCatalog;
use Illuminate\Console\Command;

class ReviewCommunityCatalogCommand extends Command
{
    protected $signature = 'communities:review-catalog {--apply : Aplica as equivalências editoriais revisadas}';

    protected $description = 'Lista ou aplica as equivalências de comunidades revisadas, preservando conteúdo e endereços';

    public function handle(ReviewCommunityCatalog $review): int
    {
        $pending = $review->pending();
        foreach ($pending as $decision) {
            $this->line($decision['source']['name'].' → '.$decision['target']['name'].' ('.$decision['area']['name'].')');
            if ($this->option('apply')) {
                $review->apply($decision, null);
            }
        }
        $this->info(count($pending).' equivalências '.($this->option('apply') ? 'aplicadas e auditadas.' : 'pendentes. Use --apply para aplicar.'));

        return self::SUCCESS;
    }
}
