<?php

namespace Pixavel;

use Pixavel\Enums\Tone;
use Pixavel\Exceptions\PixavelException;

/**
 * Rows and columns, made by {@see Ui::table()}. Say a column, and then what is special
 * about it:
 *
 *   Ui::table('api/orders')
 *       ->col('customer')->sortable()
 *       ->col('total')->number()->sortable()
 *       ->col('status')->badge(['sent' => Tone::Success])
 *       ->search()
 *       ->opens('order')
 */
class Table extends Node
{
    /** A column with this field of each row. */
    public function col(string $field, string|Expr|null $label = null): static
    {
        return $this->copy(function (self $table) use ($field, $label) {
            $table->props['columns'][] = ['label' => $label ?? Ui::headline($field), 'field' => $field];
            $table->children[] = Ui::text("{{item.{$field}}}", maxLines: 2);
        });
    }

    /** Sorts by this column when its heading is tapped. */
    public function sortable(?string $by = null): static
    {
        return $this->column(fn (array $column) => ['sort' => $by ?? $column['field'] ?? throw new PixavelException('sortable() needs the field to sort by here.')]);
    }

    public function width(int $width): static
    {
        return $this->column(fn () => ['width' => $width]);
    }

    /** @param string $align start, center or end */
    public function align(string $align): static
    {
        return $this->column(fn () => ['align' => $align], fn (Node $cell) => $cell->prop('align', $align));
    }

    /** `date`, `number`, or a kind the app adds itself. Amounts stand at the end of the column. */
    public function format(string $kind): static
    {
        $table = $this->column(cell: fn (Node $cell) => $cell->format($kind));

        return in_array($kind, ['number', 'money'], true) ? $table->align('end') : $table;
    }

    /** @param array<string|int, Tone|string> $tones value => colour */
    public function badge(array $tones = [], Tone|string $other = Tone::Muted): static
    {
        return $this->column(cell: function (Node $cell, array $column) use ($tones, $other) {
            $path = 'item.'.($column['field'] ?? throw new PixavelException('badge() follows a col().'));

            return $tones === [] ? Ui::badge("{{{$path}}}", $other) : Ui::badge("{{{$path}}}")->tones($tones, $other);
        });
    }

    /** Any piece in this column: a button, a picture, two lines. */
    public function cell(Node $cell): static
    {
        return $this->column(cell: fn () => $cell);
    }

    /** Rows can be chosen. Their keys are kept in this state. */
    public function selectable(string $state = 'selected'): static
    {
        return $this->copy(fn (self $table) => $table->model = $state);
    }

    /** Opens a page for the row that is tapped. */
    public function opens(string $page, array $params = ['id' => '{{item.id}}'], bool $replace = false): static
    {
        return parent::opens($page, $params, $replace);
    }

    public function toArray(?Build $build = null): array
    {
        if ($this->children === []) {
            throw new PixavelException('A table needs a column: `Ui::table(...)->col(\'name\')`.');
        }
        $columns = array_map(fn (array $c) => array_diff_key($c, ['field' => true]), $this->props['columns']);

        return $this->prop('columns', $columns)->toWire($build);
    }

    /**
     * Changes the column that was named last.
     *
     * @param  (callable(array<string, mixed>): array<string, mixed>)|null  $change
     * @param  (callable(Node, array<string, mixed>): Node)|null  $cell
     */
    private function column(?callable $change = null, ?callable $cell = null): static
    {
        $last = array_key_last($this->children) ?? throw new PixavelException('Name a column first: `->col(\'name\')`.');

        return $this->copy(function (self $table) use ($last, $change, $cell) {
            $column = $table->props['columns'][$last];
            if ($cell !== null) {
                $table->children = [...array_slice($table->children, 0, -1), $cell($table->children[$last], $column)];
            }
            if ($change !== null) {
                $table->props['columns'][$last] = [...$column, ...$change($column)];
            }
        });
    }
}
