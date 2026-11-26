<?php

class Fournisseur extends Model
{
    protected string $table = 'fournisseurs';
    protected string $defaultOrder = 't.societe ASC';

    public function choices(): array
    {
        return $this->options('t.societe');
    }
}
