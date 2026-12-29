<?php
declare(strict_types=1);

namespace Tracelabs\Controllers;

use Tracelabs\Core\Controller;
use Tracelabs\Core\Database;
use Tracelabs\Core\Request;
use Tracelabs\Core\Security;
use Tracelabs\Models\Investigation;
use Tracelabs\Services\CaseAccess;

final class CaseAccessController extends Controller
{
    private function deny(string $message, int $status = 403): void
    {
        http_response_code($status);
        $this->view('errors/workflow',['pageTitle'=>'Case handoff unavailable','message'=>$message,'status'=>$status]);
    }

    private function owner(int $id, Request $request): ?array
    {
        $case=$this->requireAccessibleInvestigation($id);
        if (!$case || !$this->requireCsrf($request)) return null;
        if (!CaseAccess::canManage($case,(int)$_SESSION['user_id'])) {
            $this->deny('Only this case’s owner can manage assignments.');
            return null;
        }
        return $case;
    }

    public function preview(Request $request, array $params): void
    {
        $id=(int)$params['id'];
        $case=$this->owner($id,$request);
        if (!$case) return;
        $uid=(int)$_SESSION['user_id'];
        if (!Security::checkRateLimit('case-handoff:'.$uid,24,300)) {
            $this->deny('Too many assignment requests. Wait five minutes before trying again.',429);
            return;
        }
        $recipient=CaseAccess::recipient(trim((string)$request->post('email','')),(string)$request->post('role',''),$uid);
        if (!$recipient) {
            $this->deny('That account and role combination is unavailable. Verify the exact registered email and role.',422);
            return;
        }
        $this->view('investigations/handoff',['pageTitle'=>'Confirm case handoff','investigation'=>$case,'recipient'=>$recipient]);
    }

    public function grant(Request $request,array $params): void
    {
        $id=(int)$params['id'];
        $case=$this->owner($id,$request);
        if (!$case) return;
        $uid=(int)$_SESSION['user_id'];
        if (!Security::checkRateLimit('case-handoff:'.$uid,24,300)) {
            $this->deny('Too many assignment requests. Wait five minutes before trying again.',429);
            return;
        }
        if ($request->post('confirm')!=='1') {
            $this->deny('Confirm the intended recipient and case before sharing.',422);
            return;
        }
        $db=Database::getConnection();
        $db->beginTransaction();
        try {
            Database::lockInvestigation($id);
            $locked=Investigation::findById($id);
            if (!$locked || !CaseAccess::canManage($locked,$uid)) {
                $db->rollBack(); $this->deny('Case assignment unavailable.'); return;
            }
            $recipient=CaseAccess::recipient(trim((string)$request->post('email','')),(string)$request->post('role',''),$uid);
            if (!$recipient || (string)$recipient['id']!==(string)$request->post('recipient_id','')) {
                $db->rollBack(); $this->deny('That account and role combination is unavailable. Verify the exact registered email and role.',422); return;
            }
            if (!CaseAccess::grant($id,$uid,$recipient)) {
                $db->rollBack(); $this->deny('This case already has a recorded Lead Examiner assignment, which may be inactive. Revoke that assignment in Case handoff before submitting to a different examiner.',409); return;
            }
            $db->commit();
        } catch (\Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            throw $e;
        }
        $this->redirect("/investigations/{$id}?handoff=assigned#case-handoff");
    }

    public function revoke(Request $request,array $params): void
    {
        $id=(int)$params['id'];
        $case=$this->owner($id,$request);
        if (!$case) return;
        $uid=(int)$_SESSION['user_id'];
        $member=filter_var($request->post('member_id'),FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        if (!$member) { $this->deny('Invalid assignment.',422); return; }
        $db=Database::getConnection();
        $db->beginTransaction();
        try {
            Database::lockInvestigation($id);
            $locked=Investigation::findById($id);
            if (!$locked || !CaseAccess::canManage($locked,$uid)) {
                $db->rollBack(); $this->deny('Case assignment unavailable.'); return;
            }
            if (!CaseAccess::revoke($id,$member)) {
                $db->rollBack(); $this->deny('Case assignment unavailable.'); return;
            }
            $db->commit();
        } catch (\Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            throw $e;
        }
        $this->redirect("/investigations/{$id}?handoff=revoked#case-handoff");
    }
}
