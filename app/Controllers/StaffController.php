<?php
declare(strict_types=1);
namespace Tracelabs\Controllers;

use Tracelabs\Core\Controller;
use Tracelabs\Core\Request;
use Tracelabs\Core\Security;
use Tracelabs\Services\StaffAccess;

final class StaffController extends Controller
{
    private function manager(): ?int
    {
        if (!StaffAccess::enabled()) {
            http_response_code(404); $this->view('errors/404',['uri'=>'/staff'],'landing'); return null;
        }
        $uid=$this->requireAuth();
        if (!$uid) return null;
        if (!StaffAccess::canManage($uid)) {
            http_response_code(403); $this->view('errors/403',['pageTitle'=>'Access denied','message'=>'This workspace is unavailable to your account.']); return null;
        }
        return $uid;
    }

    private function render(int $uid, ?string $error=null, ?string $invitation=null, ?string $recipient=null): void
    {
        $this->view('staff/index',['pageTitle'=>'Staff Management — TraceLab','staffAuthority'=>StaffAccess::authority($uid),
            'staffRows'=>StaffAccess::directory($uid),'pendingInvites'=>StaffAccess::pendingInvites($uid),
            'staffError'=>$error,'newInvitation'=>$invitation,'inviteRecipient'=>$recipient]);
    }

    public function index(Request $request): void
    {
        if ($uid=$this->manager()) $this->render($uid);
    }
    private function mutation(Request $request): ?int
    {
        $uid=$this->manager();
        if (!$uid || !$this->requireCsrf($request)) return null;
        if (!Security::checkRateLimit('staff-management:'.$uid,30,300)) {
            http_response_code(429); $this->render($uid,'Too many changes. Wait five minutes.'); return null;
        }
        return $uid;
    }
    public function invite(Request $request): void
    {
        if (!$uid=$this->mutation($request)) return;
        $email=strtolower(trim((string)$request->post('email','')));
        $role=(string)$request->post('role','');
        $token=StaffAccess::invite($uid,$email,$role);
        if (!$token) { http_response_code(422); $this->render($uid,'Invitation unavailable. Check the email and role; existing accounts must be approved separately.'); return; }
        $this->render($uid,null,$token,$email);
    }
    public function revokeInvite(Request $request): void
    {
        if (!$uid=$this->mutation($request)) return;
        if ($request->post('confirm')!=='1' || !StaffAccess::revokeInvite($uid,strtolower(trim((string)$request->post('email',''))))) {
            http_response_code(422); $this->render($uid,'Invitation unavailable or confirmation missing.'); return;
        }
        $this->redirect('/staff');
    }
    public function change(Request $request): void
    {
        if (!$uid=$this->mutation($request)) return;
        if ($request->post('confirm')!=='1' || !StaffAccess::change($uid,strtolower(trim((string)$request->post('email',''))),
            (string)$request->post('action',''),(string)$request->post('role',''))) {
            http_response_code(403); $this->render($uid,'Change unavailable. Verify identity, role, state, authority and confirmation.'); return;
        }
        $this->redirect('/staff');
    }
}
