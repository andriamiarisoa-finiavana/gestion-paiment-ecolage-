<?php
/**
 * Modèles : mêmes tables et mêmes règles que la version Python (SQLAlchemy).
 * Les relations sont chargées à la demande (propriétés magiques), avec un cache par requête.
 */

abstract class Model
{
    protected static string $table;
    protected static string $pk;
    protected array $data = [];
    protected array $cache = [];
    private static array $identity = [];

    public function __construct(array $data = [])
    {
        $this->data = $data;
    }

    public static function fromRow(?array $row): ?static
    {
        if (!$row) {
            return null;
        }
        $key = static::class . '#' . $row[static::$pk];
        if (isset(self::$identity[$key])) {
            self::$identity[$key]->data = $row + self::$identity[$key]->data;
            return self::$identity[$key];
        }
        return self::$identity[$key] = new static($row);
    }

    /** @return static[] */
    public static function fromRows(array $rows): array
    {
        return array_map(fn($r) => static::fromRow($r), $rows);
    }

    public static function find($id): ?static
    {
        if ($id === null || $id === '') {
            return null;
        }
        $key = static::class . '#' . $id;
        if (isset(self::$identity[$key])) {
            return self::$identity[$key];
        }
        return static::fromRow(q_one('SELECT * FROM ' . static::$table . ' WHERE ' . static::$pk . ' = ?', [$id]));
    }

    public static function findOr404($id): static
    {
        $o = static::find($id);
        if (!$o) {
            abort(404);
        }
        return $o;
    }

    /** @return static[] */
    public static function where(string $sqlWhere = '1=1', array $params = [], string $order = ''): array
    {
        $sql = 'SELECT * FROM ' . static::$table . ' WHERE ' . $sqlWhere . ($order ? " ORDER BY $order" : '');
        return static::fromRows(q_all($sql, $params));
    }

    public static function first(string $sqlWhere, array $params = [], string $order = ''): ?static
    {
        $sql = 'SELECT * FROM ' . static::$table . ' WHERE ' . $sqlWhere . ($order ? " ORDER BY $order" : '') . ' LIMIT 1';
        return static::fromRow(q_one($sql, $params));
    }

    public static function forget(): void
    {
        self::$identity = [];
    }

    public function id()
    {
        return $this->data[static::$pk] ?? null;
    }

    public function __get(string $name)
    {
        if (array_key_exists($name, $this->data)) {
            return $this->data[$name];
        }
        if (array_key_exists($name, $this->cache)) {
            return $this->cache[$name];
        }
        $m = 'get_' . $name;
        if (method_exists($this, $m)) {
            return $this->cache[$name] = $this->$m();
        }
        return null;
    }

    public function __isset(string $name): bool
    {
        return $this->__get($name) !== null;
    }

    public function toArray(): array
    {
        return $this->data;
    }
}

class Annee extends Model
{
    protected static string $table = 'annee_universitaire';
    protected static string $pk = 'id_annee';

    public static function enCours(): ?Annee
    {
        static $cache = false;
        if ($cache === false) {
            $auj = aujourdhui();
            $cache = static::first('date_debut <= ? AND date_fin >= ?', [$auj, $auj]);
        }
        return $cache;
    }

    public static function toutes(): array
    {
        return static::where('1=1', [], 'date_debut DESC');
    }

    protected function get_est_en_cours(): bool
    {
        $auj = aujourdhui();
        return $this->date_debut <= $auj && $auj <= $this->date_fin;
    }

    /** Novembre → août (10 mois) : liste de [mois, année]. */
    public function mois_academiques(): array
    {
        $an = (int) substr($this->date_debut, 0, 4);
        $mois = [[11, $an], [12, $an]];
        for ($m = 1; $m <= 8; $m++) {
            $mois[] = [$m, $an + 1];
        }
        return $mois;
    }

    public function nbInscriptions(): int
    {
        return (int) q_val('SELECT COUNT(*) FROM inscription WHERE annee_universitaire_id = ?', [$this->id_annee]);
    }
}

class Filiere extends Model
{
    protected static string $table = 'filiere';
    protected static string $pk = 'id_filiere';

    public static function toutes(): array
    {
        return static::where('1=1', [], 'code_filiere');
    }

    public function nbInscriptions(): int
    {
        return (int) q_val('SELECT COUNT(*) FROM inscription WHERE filiere_id = ?', [$this->id_filiere]);
    }
}

class Niveau extends Model
{
    protected static string $table = 'niveau';
    protected static string $pk = 'id_niveau';

    public static function tous(): array
    {
        return static::where('1=1', [], 'ordre');
    }

    protected function get_tarif(): ?Tarif
    {
        return Tarif::first('niveau_id = ?', [$this->id_niveau]);
    }

    protected function get_montant_mensuel()
    {
        return $this->tarif ? $this->tarif->montant_mensuel : null;
    }

    public function nbInscriptions(): int
    {
        return (int) q_val('SELECT COUNT(*) FROM inscription WHERE niveau_id = ?', [$this->id_niveau]);
    }
}

class Tarif extends Model
{
    protected static string $table = 'tarif';
    protected static string $pk = 'id_tarif';

    protected function get_niveau(): ?Niveau
    {
        return Niveau::find($this->niveau_id);
    }
}

class Etudiant extends Model
{
    protected static string $table = 'etudiant';
    protected static string $pk = 'id_etudiant';

    protected function get_nom_complet(): string
    {
        return trim(($this->data['nom'] ?? '') . ' ' . ($this->data['prenom'] ?? ''));
    }

    protected function get_initiales(): string
    {
        $n = mb_strtoupper(mb_substr($this->data['nom'] ?: '?', 0, 1));
        $p = mb_strtoupper(mb_substr($this->data['prenom'] ?: '?', 0, 1));
        return $n . $p;
    }

    public function inscription_annee($anneeId): ?Inscription
    {
        return Inscription::first('etudiant_id = ? AND annee_universitaire_id = ?', [$this->id_etudiant, $anneeId]);
    }

    /** Inscriptions triées par année (la plus récente d'abord). */
    public function inscriptionsParAnnee(): array
    {
        return Inscription::fromRows(q_all(
            'SELECT i.* FROM inscription i JOIN annee_universitaire a ON a.id_annee = i.annee_universitaire_id
             WHERE i.etudiant_id = ? ORDER BY a.date_debut DESC',
            [$this->id_etudiant]
        ));
    }
}

class Inscription extends Model
{
    protected static string $table = 'inscription';
    protected static string $pk = 'id_inscription';

    protected function get_etudiant(): ?Etudiant
    {
        return Etudiant::find($this->etudiant_id);
    }

    protected function get_annee_universitaire(): ?Annee
    {
        return Annee::find($this->annee_universitaire_id);
    }

    protected function get_filiere(): ?Filiere
    {
        return Filiere::find($this->filiere_id);
    }

    protected function get_niveau(): ?Niveau
    {
        return Niveau::find($this->niveau_id);
    }

    /** Paiements triés par date décroissante. */
    protected function get_paiements(): array
    {
        return Paiement::where('inscription_id = ?', [$this->id_inscription], 'date_paiement DESC, id_paiement DESC');
    }

    protected function get_libelle_classe(): string
    {
        $code = $this->code_classe ?: ($this->filiere ? $this->filiere->code_filiere : '?');
        $niv = $this->niveau ? $this->niveau->libelle : '?';
        return $code . ' — ' . $niv;
    }

    protected function get_montant_mensuel()
    {
        if ($this->niveau && $this->niveau->tarif) {
            return $this->niveau->tarif->montant_mensuel;
        }
        return 0;
    }
}

class Paiement extends Model
{
    protected static string $table = 'paiement';
    protected static string $pk = 'id_paiement';

    protected function get_inscription(): ?Inscription
    {
        return Inscription::find($this->inscription_id);
    }

    /** @return MoisPaye[] */
    protected function get_mois_payes(): array
    {
        return MoisPaye::where('paiement_id = ?', [$this->id_paiement], 'annee, mois');
    }

    protected function get_frais_uniques_total(): float
    {
        return (float) ($this->droit_inscription ?: 0) + (float) ($this->frais_generaux ?: 0);
    }

    protected function get_libelle_type(): string
    {
        $parts = [];
        if ((float) $this->droit_inscription) $parts[] = "Droit d'inscription";
        if ((float) $this->frais_generaux) $parts[] = 'Frais généraux';
        if ($this->mois_payes) $parts[] = 'Écolage';
        return $parts ? implode(' + ', $parts) : 'Paiement';
    }

    protected function get_mois_couverts_libelle(): string
    {
        if (!$this->mois_payes) {
            return '—';
        }
        return implode(', ', array_map(fn($m) => mois_nom($m->mois) . ' ' . $m->annee, $this->mois_payes));
    }
}

class MoisPaye extends Model
{
    protected static string $table = 'mois_paye';
    protected static string $pk = 'id_mois_paye';

    protected function get_libelle(): string
    {
        return mois_nom($this->mois) . ' ' . $this->annee;
    }
}

class Utilisateur extends Model
{
    protected static string $table = 'utilisateur';
    protected static string $pk = 'id_utilisateur';
}

class Journal
{
    /** Enregistre une entrée dans le journal (même table que la version Python). */
    public static function log(string $action, string $objet, ?string $detail = null, ?string $utilisateur = null): void
    {
        q_insert('journal', [
            'date_heure' => gmdate('Y-m-d H:i:s'),
            'action' => $action,
            'objet' => mb_substr($objet, 0, 200),
            'detail' => $detail,
            'utilisateur' => $utilisateur,
        ]);
    }
}

class Parametre
{
    public static function get(string $cle, string $defaut = ''): string
    {
        $v = q_val('SELECT valeur FROM parametre WHERE cle = ?', [$cle]);
        return $v === null ? $defaut : (string) $v;
    }

    public static function set(string $cle, $valeur): void
    {
        $existe = q_val('SELECT COUNT(*) FROM parametre WHERE cle = ?', [$cle]);
        if ($existe) {
            q('UPDATE parametre SET valeur = ? WHERE cle = ?', [(string) $valeur, $cle]);
        } else {
            q('INSERT INTO parametre (cle, valeur) VALUES (?, ?)', [$cle, (string) $valeur]);
        }
    }
}
