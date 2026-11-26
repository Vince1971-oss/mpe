<?php

class Client extends Model
{
    protected string $table = 'clients';
    protected string $defaultOrder = 't.nom ASC';

    public const LABEL = "COALESCE(NULLIF(t.societe,''), CONCAT_WS(' ', t.prenom, t.nom))";

    public function choices(): array
    {
        return $this->options(self::LABEL);
    }
}
