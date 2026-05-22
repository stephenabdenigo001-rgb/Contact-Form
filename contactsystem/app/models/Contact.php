<?php
require_once __DIR__ . '/../core/Model.php';

class Contact extends Model {

    public function save($data){
        $sql="INSERT INTO contacts(name,email,phone,subject,message,ip_address)
        VALUES(:name,:email,:phone,:subject,:message,:ip)";

        $stmt=$this->conn->prepare($sql);

        return $stmt->execute([
            ":name"=>$data['name'],
            ":email"=>$data['email'],
            ":phone"=>$data['phone'],
            ":subject"=>$data['subject'],
            ":message"=>$data['message'],
            ":ip"=>$data['ip_address']
        ]);
    }
}