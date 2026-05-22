<?php
require_once __DIR__ . '/../helpers/csrf.php';
require_once __DIR__ . '/../config/mail.php';

class ContactController {

    private $contact;
    private $log;

    public function __construct($c,$l){
        $this->contact=$c;
        $this->log=$l;
    }

    public function submit(){

        header('Content-Type: application/json');
        session_start();

        if(!CSRF::validate($_POST['csrf_token'] ?? '')){
            echo json_encode(['status'=>'error','message'=>'Invalid CSRF']);
            exit;
        }

        $data=[
            'name'=>htmlspecialchars($_POST['name']),
            'email'=>htmlspecialchars($_POST['email']),
            'phone'=>htmlspecialchars($_POST['phone']),
            'subject'=>htmlspecialchars($_POST['subject']),
            'message'=>htmlspecialchars($_POST['message']),
            'ip_address'=>$_SERVER['REMOTE_ADDR']
        ];

        if($this->contact->save($data)){
            $this->log->log("Contact submitted",$data['ip_address']);
            MailService::send($data);

            echo json_encode(['status'=>'success','message'=>'Sent successfully']);
        } else {
            echo json_encode(['status'=>'error','message'=>'Failed']);
        }
    }
}