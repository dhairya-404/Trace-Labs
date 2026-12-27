<?php
declare(strict_types=1);

use Tracelabs\Core\Database;
use Tracelabs\Models\Inquiry;

require __DIR__ . '/bootstrap.php';
if (!getenv('DATABASE_URL')) {
    throw new RuntimeException('Requires an isolated local audit database.');
}
$db = Database::getConnection();
verify(Database::healthy(), 'transaction and schema readiness');
$db->beginTransaction();
try {
    // Model cleanup of a server statement behind a transaction pooler.
    $statement = Database::query('SELECT CAST(? AS INTEGER)', [1]);
    $statement->fetchColumn();
    $db->exec('DEALLOCATE ALL');
    unset($statement);
    verify($db->query('SELECT 1')->fetchColumn() === 1, 'statement cleanup leaves transaction usable');
    $db->exec('CREATE TEMP SEQUENCE audit_notification START 1000000');
    $db->exec("CREATE FUNCTION pg_temp.notify_inquiry() RETURNS trigger LANGUAGE plpgsql AS
        'BEGIN PERFORM nextval(''audit_notification''); RETURN NEW; END'");
    $db->exec('CREATE TRIGGER test_notification AFTER INSERT ON inquiries
        FOR EACH ROW EXECUTE FUNCTION pg_temp.notify_inquiry()');
    $created = Inquiry::create(['company'=>'QA','contact_email'=>'qa@example.test','urgency'=>'insider',
        'sources'=>'windows, firewall, cloud','details'=>'Synthetic exercise']);
    verify((int)Database::query('SELECT id FROM inquiries WHERE docket_code=?', [$created['docket_code']])->fetchColumn()
        === $created['id'], 'receipt references inserted row even when last sequence changes');
} finally {
    $db->rollBack();
}
