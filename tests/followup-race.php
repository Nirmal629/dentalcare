<?php

// Run explicitly with php tests/followup-race.php on local MariaDB with PROCESS privilege.
use App\Models\AppointmentRequest;
use App\Models\DoctorAvailability;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Symfony\Component\Process\Process;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
function checkRace($condition, $message)
{
    if (! $condition) {
        throw new RuntimeException($message);
    }
}
$worker = isset($argv[1]);
$db = $argv[1] ?? 'test_fu_'.bin2hex(random_bytes(10));
$cfg = config('database.connections.mysql');
checkRace($app->environment('local', 'testing') && ! $app->configurationIsCached() && preg_match('/^test_fu_[a-f0-9]{20}$/D', $db) && in_array($cfg['host'], ['localhost', '127.0.0.1'], true) && empty($cfg['url']) && empty($cfg['unix_socket']), 'Requires local uncached MySQL config');
$cfg['database'] = $db;
config(['database.default' => 'mysql', 'database.connections.mysql' => $cfg, 'session.driver' => 'array', 'cache.default' => 'array', 'mail.default' => 'array', 'queue.default' => 'database', 'app.debug' => false]);
DB::purge('mysql');
$app->instance('env', 'testing');
if ($worker) {
    [,,$action,$id,$date,$time] = $argv;
    checkRace(DB::connection()->getDatabaseName() === $db && DB::selectOne('select database() as db')->db === $db, 'Wrong worker schema');
    $a = AppointmentRequest::findOrFail($id);
    $params = ['organization' => $a->organization->slug, 'appointmentRequest' => $id];
    if ($action === 'public') {
        $url = route('appointments.store', [$a->organization->slug, $a->clinic->slug]);
        $data = ['patient_name' => 'Synthetic booking', 'patient_phone' => '1234567890', 'preferred_date' => $date, 'preferred_time' => $time, 'doctor_user_id' => $a->doctor_user_id, 'contact_consent' => 'yes'];
    } elseif ($action === 'create') {
        Auth::setUser(User::findOrFail($a->doctor_user_id));
        $url = route('doctor.consultations.store', $params);
        $data = ['diagnosis' => 'Synthetic diagnosis', 'follow_up_date' => $date, 'follow_up_time' => $time, 'follow_up_consent' => 'yes'];
    } else {
        $url = URL::temporarySignedRoute('appointments.followups.'.$action, now()->addMinutes(5), $params + ['version' => $a->reminder_token_version], false);
        $data = ['preferred_date' => $date, 'preferred_time' => $time];
    }
    $req = Request::create($url, 'POST', $data, [], [], ['HTTP_ACCEPT' => 'application/json']);
    $res = $app->make(Illuminate\Contracts\Http\Kernel::class)->handle($req);
    echo json_encode([$res->getStatusCode(), array_keys(json_decode($res->getContent(), true)['errors'] ?? [])]);
    exit;
}
$server = new PDO('mysql:host='.$cfg['host'].';port='.$cfg['port'], $cfg['username'], $cfg['password']);
$server->exec("CREATE DATABASE `$db` CHARACTER SET utf8mb4");
$workers = [];
try {
    checkRace(DB::selectOne('select database() as db')->db === $db, 'Wrong schema');
    checkRace(Artisan::call('migrate', ['--force' => true, '--seed' => true]) === 0, 'Fixture migration failed');
    $base = AppointmentRequest::whereReference('DEMO-APPT-0001')->firstOrFail();
    $day = today()->addDays(10);
    DoctorAvailability::create(['organization_id' => $base->organization_id, 'clinic_id' => $base->clinic_id, 'doctor_user_id' => $base->doctor_user_id, 'weekday' => $day->dayOfWeek, 'starts_at' => '09:00', 'ends_at' => '18:00']);
    $seq = 0;
    foreach ([['create', 'create'], ['reschedule', 'reschedule'], ['create', 'reschedule'], ['cancel', 'reschedule'], ['reschedule', 'replay'], ['create', 'public'], ['reschedule', 'public']] as $i => $actions) {
        $time = (10 + $i).':00';
        $ids = [];
        foreach ($actions as $j => $action) {
            if ($action === 'replay' || $actions[0] === 'cancel' && $j === 1) {
                $ids[] = $ids[0];

                continue;
            }
            $a = $base->replicate();
            $a->reference = 'FU-TEST'.++$seq;
            $a->patient_email = null;
            $a->preferred_date = today()->addDays($seq + 20);
            $a->request_type = $action === 'create' ? $base->request_type : 'follow_up';
            $a->status = $action === 'create' ? 'present' : 'confirmed';
            $a->save();
            $ids[] = $a->id;
        }
        $before = DB::table('security_audit_logs')->max('id') ?? 0;
        DB::beginTransaction();
        DB::table('organizations')->where('id', $base->organization_id)->lockForUpdate()->firstOrFail();
        $workers = [];
        foreach ($actions as $j => $action) {
            $p = new Process([PHP_BINARY, __FILE__, $db, $action === 'replay' ? 'reschedule' : $action, $ids[$j], $day->toDateString(), $time]);
            $workers[] = $p;
            $p->start();
        }
        $limit = microtime(true) + 25;
        do {
            usleep(120000);
            $waits = $server->query("SELECT COUNT(DISTINCT t.trx_id) FROM information_schema.innodb_trx t JOIN information_schema.processlist p ON p.id=t.trx_mysql_thread_id WHERE p.db='$db' AND t.trx_state='LOCK WAIT'")->fetchColumn();
        } while ($waits < 2 && microtime(true) < $limit && $workers[0]->isRunning() && $workers[1]->isRunning());
        DB::commit();
        $results = [];
        foreach ($workers as $p) {
            $p->wait();
            $results[] = json_decode($p->getOutput(), true);
        }
        echo implode('/', $actions).' waits='.$waits.' responses='.json_encode($results).PHP_EOL;
        checkRace($waits == 2, 'No evidence of simultaneous waits');
        $codes = array_column($results, 0);
        sort($codes);
        $same = $ids[0] === $ids[1];
        checkRace($codes === [302, 422] && ! $same || $same && in_array($codes, [[302, 403], [302, 409]], true), 'Unexpected response');
        foreach ($results as $j => [$code,$errors]) {
            if ($code === 422) {
                checkRace($errors === [$actions[$j] === 'create' ? 'follow_up_time' : 'preferred_time'], 'Unexpected rejection');
            }
        }
        $winner = array_search(302, array_column($results, 0));
        $cancel = $actions[$winner] === 'cancel';
        $holds = AppointmentRequest::whereDate('preferred_date', $day)->whereTime('preferred_time', $time)->where('doctor_user_id', $base->doctor_user_id)->get();
        checkRace($holds->count() === ($cancel ? 0 : 1), 'Wrong slot count');
        if ($actions[$winner] === 'public') {
            checkRace($holds[0]->status === 'pending' && $holds[0]->request_type !== 'follow_up', 'Wrong public hold');
        } elseif (! $cancel) {
            checkRace($holds[0]->status === 'pending' && ($holds[0]->parent_appointment_request_id ?? $holds[0]->id) == $ids[$winner], 'Wrong hold');
        } else {
            checkRace(AppointmentRequest::findOrFail($ids[0])->status === 'cancelled', 'Cancel missing');
        }
        if (! $same) {
            $loser = AppointmentRequest::findOrFail($ids[1 - $winner]);
            checkRace($loser->status === ($actions[1 - $winner] === 'create' ? 'present' : 'confirmed') && $loser->reminder_action === null && ! $loser->preferred_date->isSameDay($day) && ! DB::table('consultations')->where('appointment_request_id', $loser->id)->exists(), 'Losing request changed records');
        }
        checkRace(DB::table('security_audit_logs')->where('id', '>', $before)->whereIn('action', ['consultation.follow_up_requested', 'patient.follow_up_cancelled', 'patient.follow_up_reschedule_requested'])->count() === ($actions[$winner] === 'public' ? 0 : 1), 'Unexpected audit count');
    }
    echo "PASS 7 concurrent pairs\n";
} finally {
    foreach ($workers as $p) {
        if ($p->isRunning()) {
            $p->stop();
        }
    }
    if (DB::transactionLevel()) {
        DB::rollBack();
    }
    DB::disconnect();
    $server->exec("DROP DATABASE `$db`");
}
