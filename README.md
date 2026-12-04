# Ma Petite Entreprise (MPE)

Application de gestion PHP 8 / MySQL (InnoDB), architecture MVC maison, avec PHPMailer et dompdf.

## Installation
1. Base `mpe` créée via `database/schema.sql` ; puis `php database/migrate.php` (ajoute `deleted_at` aux tables paiements, expenses, tasks, documents – idempotent).
2. Installer les dépendances PDF avec `composer install` et vérifier la présence de PHPMailer dans `vendor/PHPMailer`.
3. Identifiants BDD dans `config/config.php`.
4. Ouvrir `http://localhost/mpe/` : au premier accès, créer le compte administrateur.

Sur un hébergement où la base est déjà créée, sélectionner la base dans phpMyAdmin et importer une copie de `database/schema.sql` sans les instructions initiales `CREATE DATABASE` et `USE mpe`. Le schéma d'installation est destiné à une base vide ; sauvegarder toute base existante avant intervention. En production, désactiver le mode debug dans `config/config.php`.

## Structure
- `public/index.php` : contrôleur frontal (`?r=module/action`, ex. `?r=factures/show&id=1`)
- Apache doit activer `mod_rewrite` et autoriser les fichiers `.htaccess` : les chemins inexistants et les routes inconnues affichent une page HTTP 404. Les liens `?r=...` restent inchangés.
- L'application est installable comme PWA depuis un navigateur compatible. L'installation et le service worker nécessitent HTTPS (ou `localhost`). Seuls les fichiers statiques et une page hors connexion sont mis en cache ; les pages authentifiées et les données de gestion ne sont jamais disponibles hors ligne.
- `app/core` : Database, Model, Controller, CrudController, SalesController
- `app/controllers`, `app/models`, `app/services`, `app/views`
- `storage/` : documents téléversés, sauvegardes, logs (accès web interdit via `.htaccess`)

## Fonctionnalités
Dashboard, clients, fournisseurs, devis (→ facture), factures, paiements (statut auto), produits/services, dépenses,
tâches, agenda, notifications, documents, rapports (CA, dépenses, bénéfice, TVA collectée/déductible), utilisateurs/rôles
(admin, manager, user), corbeille (soft delete), logs, sauvegardes SQL, paramètres.

## PDF
Vue imprimable (`?r=devis/print&id=…`, `?r=factures/print&id=…`) → « Imprimer / Enregistrer en PDF » du navigateur.
Les devis et factures envoyés par email sont également générés en PDF sur le serveur avec dompdf.

## Paiement par QR code SEPA
Renseignez le nom de la société et un IBAN SEPA valide dans **Paramètres → Société**. Si le titulaire du compte diffère du nom de la société, indiquez-le dans le champ facultatif **Titulaire du compte bancaire** ; sinon, laissez ce champ vide. Ce titulaire est utilisé dans le QR et les coordonnées de paiement. Les factures dont le reste dû est positif affichent un QR code de virement EPC sur leur page et leur version imprimable, y compris le PDF joint aux emails. Le QR préremplit le bénéficiaire, l'IBAN, le reste dû et la communication de paiement dans le champ libre ; les anciennes factures sans communication particulière utilisent leur numéro. Le client confirme le virement dans une application bancaire compatible. Il ne s'agit pas d'un paiement Payconiq et aucun paiement n'est enregistré automatiquement.

Après un paiement partiel, générez un nouveau PDF : un document téléchargé ou envoyé auparavant conserve l'ancien montant. Les factures soldées et les devis n'affichent pas de QR code. La génération est locale et nécessite la bibliothèque Composer `bacon/bacon-qr-code` et l'extension PHP GD ; aucune donnée bancaire n'est envoyée à un service externe.

## Dépenses récurrentes
Dans « Dépenses récurrentes », créez un abonnement hebdomadaire, mensuel, trimestriel, semestriel ou annuel avec son montant TTC, sa TVA et sa première échéance. Chaque échéance arrivée à date est à valider ou à rejeter manuellement, dans l'ordre ; une validation permet d'ajuster la date et le montant sans modifier l'abonnement. Les échéances en attente restent à traiter, y compris après suspension puis réactivation. Une date de fin est facultative et inclusive. Pour les fréquences en mois ou années, le jour initial est conservé : pour les mois plus courts, l'échéance tombe le dernier jour du mois.

Modifier l'abonnement change les valeurs proposées pour les échéances encore à traiter ; les dépenses déjà créées ne changent pas. En cas de changement de fréquence, la prochaine échéance reste inchangée et la nouvelle fréquence s'applique après son traitement. Une suspension conserve l'historique et les échéances en attente. Les 50 dernières décisions sont affichées sous la liste. Aucun planificateur n'est nécessaire.

## Facturation récurrente
Dans **Ventes → Facturation récurrente**, créez un abonnement par client et service, avec une fréquence, une première échéance, une date de fin facultative et inclusive, un délai de paiement et les détails de facturation. Le service sélectionné préremplit la description, le prix HT et la TVA : ces valeurs sont ensuite conservées dans l'abonnement et ne suivent pas le catalogue.

Lors d'une visite authentifiée sur une autre page du site, jusqu'à cinq échéances arrivées à date sont traitées, avec une facture **brouillon** par échéance. Aucun email n'est envoyé automatiquement. Sans visite, aucune facture n'est créée ; les échéances manquées sont rattrapées progressivement aux visites suivantes. Le brouillon porte la date réelle de création, et sa ligne mentionne l'échéance initialement prévue. Son délai de paiement part de la date de création. Vérifiez le brouillon avant de l'envoyer. Il utilise la présentation standard ; vous pouvez choisir un modèle en le modifiant.

Modifier l'abonnement applique ses nouvelles valeurs à toutes les échéances pas encore générées ; les factures existantes ne changent pas. Une modification de fréquence s'applique après la prochaine échéance déjà prévue. La suspension conserve les échéances en attente et l'historique : en cas de réactivation, les échéances non générées sont rattrapées. Un client ou service supprimé bloque l'abonnement et affiche une erreur ; restaurez-le ou suspendez l'abonnement. Supprimer une facture générée ne recrée pas l'échéance.

Chaque abonnement possède une communication de paiement unique, libre ou structurée belge. Une communication structurée valide est proposée automatiquement et peut être remplacée. Elle est copiée dans les nouvelles factures, sans changer leur numéro ; modifier l'abonnement ne change pas les factures déjà créées. La migration attribue une référence aux abonnements existants, mais laisse les factures existantes inchangées. Le même numéro d'abonnement est réutilisé à chaque échéance : rapprochez les paiements avec soin.

Le QR SEPA transmet la communication structurée belge dans son champ libre : certaines applications bancaires pourraient ne pas la reconnaître comme structurée. Vérifiez le virement dans votre application ; la communication affichée sur la facture peut être saisie manuellement.

Pour une base existante, sauvegardez-la puis exécutez `php database/migrate_recurring_invoices.php` avec `database/recurring_invoices.sql` présent, puis `php database/migrate_payment_references.php` ; ces migrations sont aussi incluses dans `database/migrate.php`.

## Synchronisation Google Calendar

La synchronisation bidirectionnelle porte sur les tâches avec une échéance et un agenda dédié, nommé **MPE — Tâches** par défaut. Les événements simples créés dans cet agenda deviennent des tâches. Le titre, la description et la date sont synchronisés ; les heures Google ne sont pas conservées, car les tâches MPE ne stockent qu'une date. Les statuts sont signalés par couleur (bleu : à faire, jaune : en cours, vert : terminé). La priorité et l'assignation restent gérées dans MPE. Les tâches sans échéance et les événements récurrents ne sont pas synchronisés. Une suppression Google déplace la tâche dans la corbeille MPE ; une suppression MPE annule l'événement Google. Si une même tâche est modifiée des deux côtés avant la synchronisation, la dernière modification horodatée l'emporte.

La connexion utilise OAuth 2.0 et doit être configurée une seule fois par un administrateur :

1. Dans Google Cloud Console, créez un projet, activez **Google Calendar API** et configurez l'écran de consentement OAuth.
2. Créez un identifiant OAuth de type **Application Web**. Ajoutez comme URI de redirection autorisée l'URL HTTPS exacte de l'application terminant par `index.php?r=settings%2Fgooglecallback` (adaptez le chemin de base). L'URL `index.php?r=settings%2Fcalendar` est aussi acceptée comme URI de retour. En développement local, HTTP sur `localhost` est accepté.
3. Configurez ces variables d'environnement pour PHP :
   - `MPE_GOOGLE_CLIENT_ID` : identifiant OAuth.
   - `MPE_GOOGLE_CLIENT_SECRET` : secret OAuth.
   - `MPE_GOOGLE_REDIRECT_URI` : URI de redirection absolue et strictement identique à celle déclarée dans Google Cloud Console.
   - `MPE_GOOGLE_TOKEN_KEY` : clé aléatoire d'au moins 32 caractères, par exemple générée avec `php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"`.
4. Sauvegardez la base, puis exécutez `php database/migrate.php`. Activez cURL et OpenSSL dans PHP et vérifiez que le site est servi en HTTPS.
5. Dans **Paramètres → Google Calendar**, choisissez le nom de l'agenda à créer et connectez le compte. Après avoir accepté l'accès, lancez une première synchronisation pour y publier les tâches existantes. Lors d'une reconnexion, l'agenda déjà associé est réutilisé s'il existe encore ; le nom indiqué ne sert que si un nouvel agenda est créé.
6. Pour automatiser les changements, planifiez `php scripts/google_calendar_sync.php` toutes les cinq minutes (cron ou Planificateur de tâches). Sans planification, utilisez le bouton **Synchroniser** de l'agenda ou celui des paramètres.

Le jeton de renouvellement OAuth est chiffré avec AES-256-GCM avant d'être stocké en base ; conservez `MPE_GOOGLE_TOKEN_KEY` secrète et sauvegardez-la séparément de la base. Si la clé est perdue ou changée, déconnectez puis reconnectez le compte Google. Les identifiants OAuth restent dans l'environnement et ne sont pas enregistrés dans la base. La portée OAuth demandée est limitée aux agendas secondaires créés par l'application ; MPE n'utilise que son agenda dédié. Déconnecter dans MPE supprime le jeton local et arrête les synchronisations, sans supprimer l'agenda, ses événements ni l'autorisation accordée à l'application dans Google ; cette dernière peut être révoquée dans les paramètres de sécurité du compte Google. En mode de test de l'écran de consentement Google, les jetons peuvent expirer après sept jours.

Les nouvelles factures classiques, y compris celles issues d'un devis, reçoivent automatiquement une communication structurée belge propre à chaque facture. Les factures d'abonnement conservent leur communication propre. Les factures existantes déjà envoyées ne changent pas. Pour attribuer une communication aux anciens brouillons classiques, sauvegardez la base, mettez l'application en maintenance et exécutez `database/migrate_classic_invoice_references.sql` dans phpMyAdmin après la migration des références. Les éventuels conflits sont affichés et les brouillons concernés restent inchangés ; corrigez-les avant de renouveler l'opération. Les brouillons issus d'abonnements et ceux dans la corbeille ne sont pas modifiés.

## Emails
Configurer le SMTP dans **Paramètres → Email (SMTP)** (avec envoi de test), puis utiliser « Envoyer par email » sur un devis ou une facture. Le détail reste inclus dans le corps du message et le document PDF est joint automatiquement. Le mot de passe SMTP est stocké en clair dans la table `settings`.

## Modèles de documents
Un administrateur peut créer et désactiver plusieurs modèles dans **Administration → Modèles de documents**, pour les devis, factures et rappels. Chaque modèle propose deux dispositions, une couleur, le logo de la société, des textes et les variables `{numero}`, `{client}`, `{nom}`, `{prenom}` et `{societe}`. Les variables `{nom}` et `{prenom}` reprennent les champs du client, même lorsqu'une société est renseignée ; elles sont vides si ces champs ne sont pas remplis. Les champs email vides gardent le message habituel. Les documents existants sans modèle conservent leur présentation standard.

Choisissez le modèle à la création ou à la modification du document. Une copie des réglages et du logo est conservée dans le document : modifier ou désactiver le modèle ne change pas cette copie. Lors d'une conversion de devis, la facture commence avec la présentation standard ; choisissez un modèle de facture en la modifiant. Les données de la facture et de la société restent actualisées : pour conserver exactement un document envoyé, sauvegardez son PDF.

Pour un rappel, chargez le modèle avant de modifier le message. Le corps des rappels envoyés est archivé et consultable sur la facture ; une impression seule n'est pas archivée. La facture PDF jointe conserve son propre modèle, mais sa pièce jointe n'est pas archivée avec le rappel. Les anciennes installations nécessitent `php database/migrate_templates.php` (également inclus dans `database/migrate.php`) et le fichier `database/document_templates.sql`. Sauvegardez la base avant toute migration.

## Rappels de paiement
Sur une facture non soldée dont l'échéance est passée et dont le statut est envoyée, partielle ou impayée, utiliser **Préparer un rappel**. Le message est modifiable et peut être imprimé ou envoyé par email avec la facture PDF en pièce jointe. Le rappel indique les paiements reçus et le solde à la préparation ; vérifiez-les avant tout envoi ou impression. L'envoi réussi apparaît dans l'historique, mais pas l'impression. La facture et son statut ne sont pas modifiés.

Des frais de 2 % du solde peuvent être ajoutés au rappel en cochant explicitement la case. Vérifiez au préalable les conditions contractuelles et la réglementation applicable, notamment pour les particuliers et le premier rappel : le logiciel ne vérifie pas leur légalité. Ces frais ne sont pas enregistrés dans la facture, ne sont pas suivis dans les paiements et ne s'ajoutent pas automatiquement aux rappels suivants. Lorsque la case est cochée, le QR est retiré du PDF joint car il ne couvre que le solde de la facture. Aucun intérêt n'est calculé.
## Sauvegardes automatiques

Dans **Paramètres → Sauvegardes automatiques**, l'administrateur peut activer
ou désactiver les sauvegardes, choisir une fréquence quotidienne, hebdomadaire
(lundi) ou mensuelle (premier jour), l'heure et le nombre de fichiers à
conserver (1 à 1000). Par défaut elles sont activées chaque jour à 02:00 et
30 fichiers sont conservés. Le fuseau horaire est celui de l'application.
La limite s'applique aussi aux sauvegardes manuelles ; les plus anciens fichiers
sont supprimés après une création réussie.

Le script `scripts/backup.php` exporte la structure et les données MySQL dans
`storage/backups`. Les fichiers de `storage/documents` ne sont pas inclus :
sauvegardez-les séparément. Conservez également une copie hors du serveur et
vérifiez régulièrement la restauration.

Sur un serveur Linux, ajouter cette ligne à la crontab de l'utilisateur qui
dispose des droits d'écriture sur `storage/backups` :

```cron
* * * * * /usr/bin/php /chemin/absolu/vers/mpe/scripts/backup.php >> /chemin/absolu/vers/mpe/storage/backup.log 2>&1
```

Remplacer les deux chemins par le chemin absolu réel de l'application et
`/usr/bin/php` si nécessaire. **Remplacer l'ancienne ligne cron quotidienne**
par celle-ci : le script vérifie chaque minute si une sauvegarde est due,
et ne sauvegarde pas à chaque invocation. Une échéance manquée est rattrapée
au prochain lancement ; une erreur est consignée dans le journal et réessayée.
Le dossier `storage/backups` est créé au premier lancement. L'onglet ne crée
pas la tâche cron. Sous Windows, utiliser le Planificateur de tâches pour lancer
PHP avec le chemin absolu de `scripts/backup.php` chaque minute.
