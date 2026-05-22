<?php
require_once __DIR__. '/../core/Model.php';

class ActivityLog extends Model {

    public function log($activity,$ip){
        $sql="INSERT INTO activity_logs(activity,ip_address) VALUES(:a,:i)";
        $stmt=$this->conn->prepare($sql);
        return $stmt->execute([':a'=>$activity,':i'=>$ip]);
    }
}