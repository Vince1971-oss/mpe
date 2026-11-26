<?php

final class DocumentTemplate
{
    public const TYPES = ['devis' => 'Devis', 'factures' => 'Factures', 'rappel' => 'Rappels'];

    public static function choices(string $type): array
    {
        return Database::all('SELECT * FROM document_templates WHERE type = ? AND actif = 1 ORDER BY nom, id', [$type]);
    }

    public static function selected(string $id, string $type): ?string
    {
        if ($id === '') {
            return null;
        }
        if (!ctype_digit($id) || (int) $id < 1) {
            throw new InvalidArgumentException('Modèle invalide.');
        }
        $row = Database::one('SELECT * FROM document_templates WHERE id = ? AND type = ? AND actif = 1', [(int) $id, $type]);
        if (!$row) {
            throw new InvalidArgumentException('Ce modèle est indisponible pour ce document.');
        }
        $logo = $row['logo'] ? company_logo_data_uri() : null;
        if ($row['logo'] && $logo === null) {
            $content = file_get_contents(ROOT . '/public/assets/images/logo.png');
            if ($content === false) {
                throw new RuntimeException('Impossible de lire le logo des documents.');
            }
            $logo = 'data:image/png;base64,' . base64_encode($content);
        }
        return json_encode([
            'nom' => $row['nom'], 'couleur' => $row['couleur'], 'disposition' => $row['disposition'],
            'logo' => $logo, 'introduction' => $row['introduction'], 'pied' => $row['pied'],
            'sujet' => $row['sujet'], 'message' => $row['message'],
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    }

    public static function decode(?string $snapshot): ?array
    {
        if ($snapshot === null || $snapshot === '') {
            return null;
        }
        $template = json_decode($snapshot, true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($template) || !isset($template['nom'], $template['couleur'], $template['disposition'], $template['introduction'], $template['pied'], $template['sujet'], $template['message'])
            || !preg_match('/^#[0-9a-fA-F]{6}$/', $template['couleur'])
            || !in_array($template['disposition'], ['classique', 'compact'], true)) {
            throw new UnexpectedValueException('Le modèle enregistré du document est invalide.');
        }
        return $template;
    }

    public static function text(string $text, array $doc, ?array $client = null): string
    {
        return strtr($text, [
            '{numero}' => (string) ($doc['numero'] ?? ''),
            '{client}' => (string) ($doc['client_label'] ?? ''),
            '{nom}' => (string) ($client['nom'] ?? ''),
            '{prenom}' => (string) ($client['prenom'] ?? ''),
            '{societe}' => setting('societe_nom'),
        ]);
    }
}
