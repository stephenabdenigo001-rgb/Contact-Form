<?php
session_start();

require_once '../app/config/database.php';
require_once '../app/helpers/csrf.php';
require_once '../app/core/Model.php';
require_once '../app/models/Contact.php';
require_once '../app/models/ActivityLog.php';
require_once '../app/controllers/ContactController.php';

$db=(new Database())->getConnection();

$controller=new ContactController(new Contact($db),new ActivityLog($db));

require '../app/views/contact_form.php';