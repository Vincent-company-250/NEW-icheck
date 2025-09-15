<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *"); 
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

$host="localhost"; $user="root"; $pass=""; $db="icheck_db";
$conn=new mysqli($host,$user,$pass,$db);
if($conn->connect_error){ http_response_code(500); echo json_encode(["error"=>"DB connection failed"]); exit; }

function respond($data){ echo json_encode($data); exit; }

$method=$_SERVER['REQUEST_METHOD'];
$api=$_GET['api']??'';

if($api==="report" && $method==="POST"){
    $plate=$_POST['plate']??'---';
    $severity=$_POST['severity']??'low';
    $ownerName=$_POST['ownerName']??'---';
    $ownerPhone=$_POST['ownerPhone']??'---';
    $location=$_POST['location']??'---';
    $time=date("Y-m-d H:i:s");

    $photoName='';
    if(isset($_FILES['photo']) && $_FILES['photo']['error']===0){
        if(!file_exists('uploads')) mkdir('uploads',0777,true);
        $ext=pathinfo($_FILES['photo']['name'],PATHINFO_EXTENSION);
        $photoName='uploads/photo_'.time().'.'.$ext;
        move_uploaded_file($_FILES['photo']['tmp_name'],$photoName);
    }

    $stmt=$conn->prepare("INSERT INTO incidents (plate,severity,location,time,ownerName,ownerPhone,photo) VALUES (?,?,?,?,?,?,?,?)");
    $stmt->bind_param("ssssssss",$plate,$severity,$location,$time,$ownerName,$ownerPhone,$photoName);
    $stmt->execute();
    $id=$stmt->insert_id; $stmt->close();
    respond(["success"=>true,"report"=>["id"=>$id,"plate"=>$plate,"severity"=>$severity,"ownerName"=>$ownerName,"ownerPhone"=>$ownerPhone,"location"=>$location,"photo"=>$photoName]]);
}

if($api==="incidents" && $method==="GET"){
    $res=$conn->query("SELECT * FROM incidents ORDER BY time DESC");
    $incidents=[];
    while($row=$res->fetch_assoc()) $incidents[]=$row;
    respond($incidents);
}

respond(["error"=>"Endpoint not found"]);
?>
