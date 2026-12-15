<?php
require 'vendor/autoload.php';
require_once 'db.php';

$app = new \Slim\Slim();
$app->response->headers->set('Content-Type', 'application/json');

//API para detallecontable
$app->get('/lstdetcont/:origen/:idorigen', function($origen, $idorigen){
    $db = new dbcpm();
    $query = "SELECT a.id, a.origen, a.idorigen, a.idcuenta, CONCAT('(', b.codigo, ') ', b.nombrecta) AS desccuentacont, ";
    $query.= "a.debe, a.haber, a.conceptomayor, c.nomproyecto AS idproyecto, a.anulado ";
    $query.= "FROM detallecontable a INNER JOIN cuentac b ON b.id = a.idcuenta LEFT JOIN proyecto c ON a.idproyecto = c.id ";
    $query.= "WHERE a.origen = ".$origen." AND a.idorigen = ".$idorigen." ";
    $query.= "ORDER BY a.debe DESC, a.haber, b.codigo";
    $res1 = $db->getQuery($query);

    $query = "SELECT 0 AS id, origen, idorigen, IF(SUM(debe) = SUM(haber), 0, -1) AS idcuenta, 'Total de partida' AS desccuentacont, ";
    $query.= "SUM(debe) AS debe, SUM(haber) AS haber, IF(SUM(debe) = SUM(haber), 'Partida cuadrada', 'Partida descuadrada') AS conceptomayor ";
    $query.= "FROM detallecontable ";
    $query.= "WHERE origen = ".$origen." AND idorigen = ".$idorigen." ";
    $query.= "GROUP BY origen, idorigen";
    $res2 = $db->getQuery($query);

    if(count($res1) > 0){ array_push($res1, $res2[0]); }
    print json_encode($res1);
});

$app->get('/getdetcont/:iddetcont', function($iddetcont){
    $db = new dbcpm();
    $query = "SELECT a.id, a.origen, a.idorigen, a.idcuenta, CONCAT('(', b.codigo, ') ', b.nombrecta) AS desccuentacont, ";
    $query.= "a.debe, a.haber, a.conceptomayor ";
    $query.= "FROM detallecontable a INNER JOIN cuentac b ON b.id = a.idcuenta ";
    $query.= "WHERE a.id = ".$iddetcont;
    print $db->doSelectASJson($query);
});

$app->get('/sumpartida/:origen/:idorigen', function($origen, $idorigen){
    $db = new dbcpm();
    $sumas = $db->getQuery("SELECT SUM(debe) AS sumdebe, SUM(haber) AS sumhaber FROM detallecontable WHERE origen = $origen AND idorigen = $idorigen")[0];
    print json_encode($sumas);
});

$app->post('/c', function(){
    $d = json_decode(file_get_contents('php://input'));
    $db = new dbcpm();
    if(!isset($d->idproyecto)) { $d->idproyecto = 0; };
    $query = "INSERT INTO detallecontable(origen, idorigen, idcuenta, debe, haber, conceptomayor, idproyecto) ";
    $query.= "VALUES($d->origen, $d->idorigen, $d->idcuenta, $d->debe, $d->haber, '$d->conceptomayor', $d->idproyecto)";
    $db->doQuery($query);

    $lastid = $db->getLastId();

    // $db, $idorigen, $origen, $idusuario, $movimiento, $antes = null
    if(isset($d->idusuario)) {
        insertarBitacora($db, $lastid, 6, $d->idusuario, 'C');
    }
});

$app->post('/u', function(){
    $d = json_decode(file_get_contents('php://input'));
    $db = new dbcpm();
    $existe = false;

    if(2 == $d->origen) {
        $existe = $db->getOneField("SELECT id FROM compraproyecto WHERE idcompra = $d->idorigen AND idcuentac = $d->anterior");
        $cuenta = $db->getOneField("SELECT codigo FROM cuentac WHERE id = $d->idcuenta");   
    }

    $antes = $db->getQuery("SELECT * FROM detallecontable WHERE id = ".$d->id)[0];

    if($existe > 0) {
        if (preg_match('/^[56]/', $cuenta)) {
            // La cuenta empieza con 5 o 6
            $query = "UPDATE compraproyecto SET idcuentac = $d->idcuenta, monto = $d->debe WHERE id = $existe";
            $db->doQuery($query);
        } else {
            // Si la cuenta no es de gasto matar el proceso
            $db->doQuery("DELETE FROM compraproyecto WHERE id = $existe");
            // die('No se puede cambiar la cuenta contable, porque la cuenta no es cuenta de gasto y la compra ya tiene un detalle de gasto asociado.');
        }
    }

    $query = "UPDATE detallecontable SET idcuenta = $d->idcuenta, debe = $d->debe, haber = $d->haber, ";
    $query.= "conceptomayor = '$d->conceptomayor' WHERE id = $d->id";
    $db->doQuery($query);

    if(isset($d->idusuario)) {
        insertarBitacora($db, $d->id, 6, $d->idusuario, 'M', $antes);
    }
});

$app->post('/d', function(){
    $d = json_decode(file_get_contents('php://input'));
    $db = new dbcpm();

    $antes = $db->getQuery("SELECT * FROM detallecontable WHERE id = ".$d->id)[0];

    if(isset($d->idcompra)) {
        $idcuenta = $db->getOneField("SELECT idcuenta FROM detallecontable WHERE id = $d->id");
        $existe = $db->getOneField("SELECT id FROM compraproyecto WHERE idcompra = $d->idcompra AND idcuentac = $idcuenta"); 

        if($existe > 0) {
            $db->doQuery("DELETE FROM compraproyecto WHERE id = $existe");
        }
    }

    $query = "DELETE FROM detallecontable WHERE id = ".$d->id;
    $db->doQuery($query);

    if(isset($d->idusuario)) {
        insertarBitacora($db, $d->id, 6, $d->idusuario, 'E', $antes);
    }
});

$app->post('/rptdetcontfact', function(){
    $d = json_decode(file_get_contents('php://input'));
    $db = new dbcpm();

    $fProv = "AND c.idproveedor = ".$d->idprov." ";
    $fSerie = "AND c.serie = '".$d->serie."' ";
    $fDoc = "AND c.documento = ".$d->documento." ";
    $fDel = "AND c.fechaingreso >= '".$d->fdelstr."' ";
    $fAl = "AND c.fechaingreso <= '".$d->falstr."' ";

    $query = "SELECT d.id AS idproveedor, d.nit, d.nombre, c.id AS idcompra, CONCAT(c.serie, '-',c.documento) AS documento, ";
    $query.= "c.fechaingreso, c.fechapago, c.totfact, b.codigo, b.nombrecta,  a.debe, a.haber, a.conceptomayor, c.fechafactura ";
    $query.= "FROM detallecontable a INNER JOIN cuentac b ON b.id = a.idcuenta INNER JOIN compra c ON c.id = a.idorigen ";
    $query.= "INNER JOIN proveedor d ON d.id = c.idproveedor ";
    $query.= "WHERE a.origen = 2 ";
    $query.= (int)$d->idprov > 0 ? $fProv : "";
    $query.= $d->serie != '' ? $fSerie : "";
    $query.= (int)$d->documento > 0 ? $fDoc : "";
    $query.= $d->fdelstr != '' ? $fDel : "";
    $query.= $d->falstr != '' ? $fAl : "";
    $query.= (int)$d->idempresa > 0 ? "AND c.idempresa = $d->idempresa ": "";
    $query.= "ORDER BY c.fechaingreso, d.nombre, c.serie, c.documento, a.debe DESC, b.codigo";

    //print $query;

    print $db->doSelectASJson($query);
});

$app->post('/rptdetcontdocs', function(){
    $d = json_decode(file_get_contents('php://input'));
    $db = new dbcpm();
    $conn = $db->getConn();

    $fBco = "AND c.id = ".$d->idbanco." ";
    $fTipo = "AND d.abreviatura = '".$d->abreviatura."' ";
    $fDel = "AND b.fecha >= '".$d->fdelstr."' ";
    $fAl = "AND b.fecha <= '".$d->falstr."' ";

    $query = "SELECT c.id AS idbanco, c.nombre AS banco, d.abreviatura, CONCAT('(', d.abreviatura,') ', d.descripcion) AS tipo, ";
    $query.= "b.id AS idtran, b.fecha, b.numero, b.beneficiario, b.concepto, b.monto, e.codigo, e.nombrecta, a.debe, a.haber, a.conceptomayor ";
    $query.= "FROM detallecontable a INNER JOIN tranban b ON b.id = a.idorigen INNER JOIN banco c ON c.id = b.idbanco ";
    $query.= "INNER JOIN tipomovtranban d ON d.abreviatura = b.tipotrans INNER JOIN cuentac e ON e.id = a.idcuenta ";
    $query.= "WHERE a.origen = 1 AND c.idempresa = ".$d->idempresa." ";
    $query.= (int)$d->idbanco > 0 ? $fBco : "";
    $query.= $d->abreviatura != '' ? $fTipo : "";
    $query.= $d->fdelstr != '' ? $fDel : "";
    $query.= $d->falstr != '' ? $fAl : "";
    $query.= "ORDER BY c.nombre, d.abreviatura, b.numero, a.debe DESC";
    $data = $conn->query($query)->fetchAll(5);
    print json_encode($data);
});

function insertarBitacora ($db, $idorigen, $origen, $idusuario, $movimiento, $antes = null) {
    if ($idorigen == 0 || $origen == 0 || $idusuario == 0 || $movimiento == '') {
        return;
    }

    $resultado = $db->getQuery("SELECT * FROM detallecontable WHERE id = $idorigen");
    $despues = isset($resultado[0]) ? $resultado[0] : null;

    $query = "INSERT INTO bitacora(idorigen, origen, fecha, idusuario, movimiento, antes, despues) VALUES 
    ($idorigen, $origen, DATE_FORMAT(NOW(), '%Y-%m-%d'), $idusuario, '$movimiento', " 
    . ($antes ? "'" . json_encode($antes) . "'" : 'NULL') . ", " . ($despues !== null ? "'" . json_encode($despues) . "'" : 'NULL') . ")";
    $db->doQuery($query);
}

$app->run();