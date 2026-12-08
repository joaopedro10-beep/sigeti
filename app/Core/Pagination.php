<?php

namespace App\Core;

/**
 * Paginação no servidor com marcação Bootstrap 5 (tema Mazer).
 *
 * $pagination = Pagination::fromRequest($total, 15);
 * $model->...->limit($pagination->limit())->offset($pagination->offset());
 * echo $pagination->render("/tecnico/chamados", ["q" => $search]);
 */
class Pagination
{
    private int $page;
    private int $pages;

    public function __construct(
        private readonly int $total,
        private readonly int $perPage,
        int $page = 1,
        private readonly int $range = 2
    ) {
        $this->pages = max(1, (int)ceil($total / max(1, $perPage)));
        // Página fora do intervalo vira a mais próxima válida (sem redirecionar)
        $this->page = min(max(1, $page), $this->pages);
    }

    /** Lê a página de ?page= (inteiro >= 1; qualquer outra coisa vira 1). */
    public static function fromRequest(int $total, int $perPage): self
    {
        $page = filter_input(INPUT_GET, "page", FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]);
        return new self($total, $perPage, $page ?: 1);
    }

    public function page(): int
    {
        return $this->page;
    }

    public function pages(): int
    {
        return $this->pages;
    }

    public function total(): int
    {
        return $this->total;
    }

    public function limit(): int
    {
        return $this->perPage;
    }

    public function offset(): int
    {
        return ($this->page - 1) * $this->perPage;
    }

    /** Ex.: "Mostrando 16 a 30 de 52 chamados" / "1 resultado" */
    public function summary(string $noun = "registros"): string
    {
        if ($this->total === 0) {
            return "Nenhum resultado";
        }

        if ($this->total === 1) {
            return "1 resultado";
        }

        $from = $this->offset() + 1;
        $to = min($this->offset() + $this->perPage, $this->total);

        return "Mostrando {$from} a {$to} de {$this->total} {$noun}";
    }

    /**
     * Links das páginas. $query: parâmetros a manter na URL (ex.: busca); vazios são omitidos.
     */
    public function render(string $path, array $query = []): string
    {
        if ($this->pages <= 1) {
            return "";
        }

        $query = array_filter($query, fn($value) => $value !== null && $value !== "");

        $html = '<nav aria-label="Paginação"><ul class="pagination pagination-primary justify-content-center mb-0">';
        $html .= $this->item($path, $query, $this->page - 1, "&laquo;", "Página anterior", $this->page === 1);

        $start = max(1, $this->page - $this->range);
        $end = min($this->pages, $this->page + $this->range);

        if ($start > 1) {
            $html .= $this->item($path, $query, 1, "1");
            if ($start > 2) {
                $html .= '<li class="page-item disabled"><span class="page-link">&hellip;</span></li>';
            }
        }

        for ($i = $start; $i <= $end; $i++) {
            $html .= $this->item($path, $query, $i, (string)$i, null, false, $i === $this->page);
        }

        if ($end < $this->pages) {
            if ($end < $this->pages - 1) {
                $html .= '<li class="page-item disabled"><span class="page-link">&hellip;</span></li>';
            }
            $html .= $this->item($path, $query, $this->pages, (string)$this->pages);
        }

        $html .= $this->item($path, $query, $this->page + 1, "&raquo;", "Próxima página", $this->page === $this->pages);

        return $html . '</ul></nav>';
    }

    private function item(
        string $path,
        array $query,
        int $page,
        string $label,
        ?string $title = null,
        bool $disabled = false,
        bool $active = false
    ): string {
        if ($disabled) {
            return '<li class="page-item disabled"><span class="page-link">' . $label . '</span></li>';
        }

        $href = htmlspecialchars(url($path) . "?" . http_build_query($query + ["page" => $page]), ENT_QUOTES);
        $attrs = $title ? ' title="' . $title . '" aria-label="' . $title . '"' : "";

        if ($active) {
            return '<li class="page-item active" aria-current="page"><span class="page-link">' . $label . '</span></li>';
        }

        return '<li class="page-item"><a class="page-link" href="' . $href . '"' . $attrs . '>' . $label . '</a></li>';
    }
}
