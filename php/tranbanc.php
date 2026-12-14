<?php
require 'vendor/autoload.php';
require_once 'db.php';
require_once 'NumberToLetterConverter.class.php';
require_once 'ConciliacionAutomatica.php';
require 'Reportes.php';

$app = new \Slim\Slim();
$app->response->headers->set('Content-Type', 'application/json');

function wsMtsGetResultField($response, $field)
{
    if (is_object($response) && isset($response->{$field})) {
        return $response->{$field};
    }

    if (is_array($response) && isset($response[$field])) {
        return $response[$field];
    }

    return $response;
}

//API para transacciones bancarias
$app->get('/lsttranbanc/:idbanco(/:tipotrans)', function($idbanco, $tipotrans = ''){
    $db = new dbcpm();
    $query = "SELECT a.id, a.idbanco, CONCAT(b.nombre, ' (', b.nocuenta, ')') AS nombanco, a.tipotrans, a.numero, a.fecha, a.monto, ";
    $query.= "a.beneficiario, a.concepto, a.operado, a.anticipo, a.idbeneficiario, a.origenbene, a.anulado, a.fechaanula, a.tipocambio, a.impreso, a.fechaliquida, a.esnegociable, ";
    $query.= "CONCAT('OT: ', c.idpresupuesto, '-', c.correlativo, ' (', e.nombre,')') AS ot, a.iddetpresup, a.iddetpagopresup, a.idproyecto, a.iddocliquida, a.pendiente ";
    $query.= "FROM tranban a INNER JOIN banco b ON b.id = a.idbanco ";
    $query.= "LEFT JOIN detpresupuesto c ON c.id = a.iddetpresup LEFT JOIN presupuesto d ON d.id = c.idpresupuesto LEFT JOIN proveedor e ON e.id = c.idproveedor ";
    $query.= "WHERE a.idbanco = ".$idbanco." ";
    $query.= $tipotrans === '' ? '' : " AND a.tipotrans = '$tipotrans' ";
    $query.= "ORDER BY a.pendiente, a.fecha DESC, a.operado, b.nombre, a.tipotrans, a.numero";
    print $db->doSelectASJson($query);
});

$app->post('/lsttran', function(){
    $d = json_decode(file_get_contents('php://input'));    
    if(!isset($d->tipotrans)){ $d->tipotrans = ''; };
    if(!isset($d->idot)){ $d->idot = 0; }
    $db = new dbcpm();
    $query = "SELECT a.id, a.idbanco, CONCAT(b.nombre, ' (', b.nocuenta, ')') AS nombanco, a.tipotrans, a.numero, a.fecha, a.monto,  a.retisr, a.montooriginal, a.isr, a.montocalcisr, ";
    $query.= "a.beneficiario, a.concepto, a.operado, a.anticipo, a.idbeneficiario, a.origenbene, a.anulado, a.fechaanula, a.tipocambio, a.impreso, a.fechaliquida, a.esnegociable, ";
    $query.= "CONCAT('OT: ', c.idpresupuesto, '-', c.correlativo, ' (', e.nombre,')') AS ot, a.iddetpresup, a.iddetpagopresup, a.idproyecto, a.iddocliquida, a.pendiente ";
    $query.= "FROM tranban a INNER JOIN banco b ON b.id = a.idbanco ";
    $query.= "LEFT JOIN detpresupuesto c ON c.id = a.iddetpresup LEFT JOIN presupuesto d ON d.id = c.idpresupuesto LEFT JOIN proveedor e ON e.id = c.idproveedor ";
    $query.= "WHERE a.idbanco = $d->idbanco ";
    $query.= $d->fdelstr != "" ? "AND a.fecha >= '$d->fdelstr' " : "";
    $query.= $d->falstr != "" ? "AND a.fecha <= '$d->falstr' " : "";
    $query.= $d->tipotrans != '' ? "AND a.tipotrans = '$d->tipotrans' " : "";
    $query.= (int)$d->idot > 0 ? "AND a.iddetpresup = $d->idot " : '';
    $query.= "ORDER BY a.pendiente DESC, a.fecha DESC, a.operado, b.nombre, a.tipotrans, a.numero";
    print $db->doSelectASJson($query);
});

$app->get('/gettran/:idtran', function($idtran){
    $db = new dbcpm();
    $query = "SELECT a.id, a.idbanco, CONCAT(b.nombre, ' (', b.nocuenta, ')') AS nombanco, a.tipotrans, a.numero, a.fecha, a.monto,  a.retisr, a.montooriginal, a.isr, a.montocalcisr, ";
    $query.= "a.beneficiario, a.concepto, a.operado, a.anticipo, a.idbeneficiario, a.origenbene, a.anulado, c.razon, a.fechaanula, a.tipocambio, d.simbolo AS moneda, a.impreso, a.fechaliquida, a.esnegociable, ";
    $query.= "CONCAT('OT: ', e.idpresupuesto, '-', e.correlativo, ' (', g.nombre,')') AS ot, a.iddetpresup, a.iddetpagopresup, a.idproyecto, a.iddocliquida, IFNULL(group_concat(h.id), group_concat(i.idrecibocli)) AS idrecibocli, a.numban, ";
    $query.= "a.idusuario, a.ultusuario, a.pendiente ";
    $query.= "FROM tranban a INNER JOIN banco b ON b.id = a.idbanco LEFT JOIN razonanulacion c ON c.id = a.idrazonanulacion LEFT JOIN moneda d ON d.id = b.idmoneda ";
    $query.= "LEFT JOIN detpresupuesto e ON e.id = a.iddetpresup LEFT JOIN presupuesto f ON f.id = e.idpresupuesto LEFT JOIN proveedor g ON g.id = e.idproveedor LEFT JOIN recibocli h ON a.id = h.idtranban ";
    $query.= "LEFT JOIN reclitran i ON i.idtranban = a.id ";
    $query.= "WHERE a.id = ".$idtran;
    // print $query;
    print $db->doSelectASJson($query);
});

function insertaDetalleContable($d, $idorigen){
    $db = new dbcpm();
    $origen = 1;
    //Verificacion si la moneda es local o no
    $tc = 1.00;
    $query = "SELECT eslocal FROM moneda WHERE id = (SELECT idmoneda FROM banco WHERE id = $d->idbanco)";
    $noeslocal = (int)$db->getOneField($query) == 0;
    if($noeslocal){ $tc = (float)$d->tipocambio; };

    //Inicia inserción automática de detalle contable de transacción bancaria
    //Si es C o B, va de la cuenta por liquidar o de la cuenta de proveedores en el debe al banco en el haber
    $idempresa = (int)$db->getOneField("SELECT idempresa FROM banco WHERE id = ".$d->idbanco);
    $ctabco = (int)$db->getOneField("SELECT idcuentac FROM banco WHERE id = ".$d->idbanco);
    $tc = $tc > 1 ? $tc : (float)$db->getOneField("SELECT a.tipocambio FROM moneda a INNER JOIN banco b ON a.id = b.idmoneda WHERE b.id = ".$d->idbanco);

    $cuenta = (int)$db->getOneField("SELECT idcuentac FROM detcontempresa WHERE idempresa = ".$idempresa." AND idtipoconfig = ".((int)$d->anticipo === 1 ? 5 : 3));


    if($cuenta > 0){
        $query = "INSERT INTO detallecontable(origen, idorigen, idcuenta, debe, haber, conceptomayor) VALUES(";
        $query.= "$origen, $idorigen, $cuenta, ".round((float)$d->monto * $tc, 2).", 0.00, '$d->concepto')";
        $db->doQuery($query);
    };

    if($ctabco > 0){
        $query = "INSERT INTO detallecontable(origen, idorigen, idcuenta, debe, haber, conceptomayor) VALUES(";
        $query.= "$origen, $idorigen, $ctabco, 0.00, ".round((float)$d->monto * $tc, 2).", '$d->concepto')";
        $db->doQuery($query);
    };
};

function insertaDetalleContableInverso($iddocliquida, $idorigen){
    $db = new dbcpm();
    $query = "INSERT INTO detallecontable(origen, idorigen, idcuenta, debe, haber, conceptomayor, anulado) ";
    $query.= "SELECT 1, $idorigen, idcuenta, haber, debe, conceptomayor, 0 FROM detallecontable ";
    $query.= "WHERE origen = 1 AND idorigen = $iddocliquida AND anulado = 0";
    $db->doQuery($query);
};

$app->post('/doinsdetcont', function(){
    $d = json_decode(file_get_contents('php://input'));
    insertaDetalleContable($d->obj, $d->lastid);
});

function updateGastosOT($iddetpresup){
    $db = new dbcpm();

    //$idot = $db->getOneField("SELECT idpresupuesto FROM detpresupuesto WHERE id = $iddetpresup");
    $idot = 0;
    if((int)$idot > 0){
        $query = "UPDATE presupuesto SET gastado = (IFNULL(montoGastadoPresupuesto(id), 0) + IFNULL(getMontoISROT(id, 1), 0)) WHERE id >= $idot";
        //$db->doQuery($query);
    }
}

$app->post('/c', function(){
    $d = json_decode(file_get_contents('php://input'));
    $db = new dbcpm();
    $ttsalida = ['C', 'B'];
    $tentrada = ['D', 'R'];
    $d->numban = !isset($d->numban) ? 'null' : $d->numban;
    $query = "INSERT INTO tranban(idbanco, tipotrans, fecha, monto, beneficiario, concepto, numero, anticipo, idbeneficiario, origenbene, tipocambio, esnegociable, iddetpresup, ";
    $query.= "iddetpagopresup, idproyecto, iddocliquida, retisr, montooriginal, isr, montocalcisr, numban, idusuario) ";
    $query.= "VALUES(".$d->idbanco.", '".$d->tipotrans."', '".$d->fechastr."', ".$d->monto.", '".$d->beneficiario."', '".$d->concepto."', ";
    $query.= $d->numero.", ".$d->anticipo.", ".$d->idbeneficiario.", ".$d->origenbene.", ".$d->tipocambio.", $d->esnegociable, $d->iddetpresup, ";
    $query.= "$d->iddetpagopresup, $d->idproyecto, $d->iddocliquida, $d->retisr, $d->montooriginal, $d->isr, $d->montocalcisr, $d->numban, $d->idusuario)";
    $db->doQuery($query);
    $lastid = $db->getLastId();
    if ($lastid > 0) {
        $tipo = "success";
        $mensaje = "Transacción insertada con éxito.";
    }
    if((int)$d->iddocliquida > 0){
        $db->doQuery("UPDATE tranban SET liquidado = 1 WHERE id = $d->iddocliquida");
    }
    if(in_array($d->tipotrans, $tentrada)){
        if($d->iddocliquida > 0){
            $db->doQuery("DELETE FROM detpagocompra WHERE idtranban = $d->iddocliquida");
            $db->doQuery("UPDATE tranban SET idfact = NULL where id = $d->iddocliquida");
            // $db->doQuery("UPDATE tranban SET anticipo = WHERE id = $d->iddocliquida");
            $idreembolso = (int)$db->getOneField("SELECT a.id FROM reembolso a INNER JOIN dettranreem b ON b.idreembolso = a.id WHERE b.idtranban = $d->iddocliquida");
            $db->doQuery("DELETE FROM dettranreem WHERE idtranban = $d->iddocliquida");
            $db->doQuery("UPDATE reembolso SET pagado = 0 WHERE id = $idreembolso");
        };

        if ((int)$d->idrecibocli > 0) {
            $idempresa = $db->getOneField("SELECT idempresa FROM banco WHERE id = $d->idbanco");
            $recibos = count($d->idrecibocli);
            if ($recibos > 0) {
                $i = 0;
                while ($recibos > $i) {
                    $recibo = $d->idrecibocli[$i];
                    $db->doQuery("INSERT INTO reclitran(idrecibocli, idtranban, monto) VALUES($recibo, $lastid, $d->monto)");
                    $i++;
                }
            }
            $idrecibo = $d->idrecibocli[0];
            $cuenta_cliente = $db->getOneField("SELECT c.id FROM recibocli a INNER JOIN contrato b ON a.idcliente = b.idcliente AND b.inactivo = 0 AND b.idempresa = $idempresa 
            INNER JOIN cuentac c ON b.idcuentac = c.codigo AND c.idempresa = $idempresa WHERE a.id = $idrecibo");
            $cuenta_default = isset($cuenta_cliente) ? $cuenta_cliente : $db->getOneFiled("SELECT idcuentac FROM detcontempresa WHERE idempresa = $idempresa AND idtipoconfig = 30");
        }
    }
    if(in_array($d->tipotrans, $ttsalida)){
        if($d->tipotrans === 'C'){ $db->doQuery("UPDATE banco SET correlativo = correlativo + 1 WHERE id = ".$d->idbanco); }
        if((int)$d->iddocliquida > 0){
            insertaDetalleContableInverso($d->iddocliquida, $lastid);
        }else{
            insertaDetalleContable($d, $lastid);
        }
        //Actualización de pago de OT, en caso de que tenga OT
        if((int)$d->iddetpresup > 0 && (int)$d->iddetpagopresup > 0){
            $query = "UPDATE detpagopresup SET pagado = 1, origen = 1, idorigen = $lastid WHERE id = $d->iddetpagopresup";
            $db->doQuery($query);
            updateGastosOT($d->iddetpresup);
        }
    }elseif(in_array($d->tipotrans, $tentrada)){
        $cuenta_cliente = 0;
        $ctabco = (int)$db->getOneField("SELECT idcuentac FROM banco WHERE id = ".$d->idbanco);
        $monto = round(((float)$d->monto * (float)$d->tipocambio), 2);
        if($ctabco > 0){
            $query = "INSERT INTO detallecontable(origen, idorigen, idcuenta, debe, haber, conceptomayor) VALUES(";
            $query.= "1, ".$lastid.", ".$ctabco.", $monto, 0.00, '".$d->concepto."')";
            $db->doQuery($query);
        }
        if ($d->idrecibocli > 0) {
            if ($cuenta_cliente > 0) {
                $query = "INSERT INTO detallecontable(origen, idorigen, idcuenta, debe, haber, conceptomayor) 
                    VALUES(1, $lastid, $cuenta_cliente, 0.00, $monto, '$d->concepto')";
                $db->doQuery($query);
            } else {
                $tipo = "warning";
                $mensaje = "No se encontro cuenta de cliente, favor revisar.";
            }
        }
    }
    // ($db, $idorigen, $origen, $idusuario, $movimiento, $antes = null)
    insertarBitacora($db, $lastid, 1, $d->idusuario, 'C');
    print json_encode([ 'lastid' => $lastid, 'tipo' => $tipo, 'mensaje' => $mensaje ]);
});

$app->post('/u', function(){
    $d = json_decode(file_get_contents('php://input'));
    $db = new dbcpm();
    $ttsalida = ['C', 'B'];
    $tentrada = ['D', 'R'];
    $d->numban = !isset($d->numban) ? 'null' : $d->numban;
    $antes = $db->getQuery("SELECT * FROM tranban WHERE id = ".$d->id)[0];
    $query = "UPDATE tranban SET tipotrans = '".$d->tipotrans."', ";
    $query.= "fecha = '$d->fechastr', monto = $d->monto, beneficiario = '$d->beneficiario', concepto = '$d->concepto', ";
    $query.= "operado = $d->operado, numero = $d->numero, anticipo = $d->anticipo, idbeneficiario = $d->idbeneficiario, ";
    $query.= "origenbene = $d->origenbene, tipocambio = $d->tipocambio, esnegociable = $d->esnegociable, iddetpresup = $d->iddetpresup, ";
    $query.= "iddetpagopresup = $d->iddetpagopresup, idproyecto = $d->idproyecto, iddocliquida = $d->iddocliquida, numban = $d->numban, ultusuario = $d->idusuario ";
    $query.= "WHERE id = $d->id";
    $db->doQuery($query);
    if((int)$d->iddocliquida > 0){
        $db->doQuery("UPDATE tranban SET liquidado = 1 WHERE id = $d->iddocliquida");
    }

    insertarBitacora($db, $d->id, 1, $d->idusuario, 'M', $antes);

    //Fix para que libere compras o pagos de OTs si ponenen la palabra ANULADO en beneficiario o concepto. 04/11/2020
    $enBene = strpos(strtoupper($d->beneficiario), 'ANULA');
    $enConc = strpos(strtoupper($d->concepto), 'ANULA');
    if ($enBene !== false || $enConc !== false) {
        $db->doQuery("DELETE FROM detpagocompra WHERE idtranban = $d->id");
        $db->doQuery("UPDATE reembolso SET idtranban = 0 WHERE idtranban = $d->id");
    
        $tran = $db->getQuery("SELECT iddetpresup, iddetpagopresup FROM tranban WHERE id = $d->id")[0];
        if((int)$tran->iddetpresup > 0 && (int)$tran->iddetpagopresup > 0){
            $query = "UPDATE detpagopresup SET pagado = 0, origen = 1, idorigen = 0 WHERE id = $tran->iddetpagopresup AND origen = 1 AND idorigen = $d->id";
            $db->doQuery($query);
            updateGastosOT($tran->iddetpresup);
        }
    }

    // reinsertar detalle contable
    $query = "DELETE FROM detallecontable WHERE origen = 1 AND idorigen = $d->id";
    $db->doQuery($query);

    if(in_array($d->tipotrans, $ttsalida)){
        //if($d->tipotrans === 'C'){ $db->doQuery("UPDATE banco SET correlativo = correlativo + 1 WHERE id = ".$d->idbanco); }
        if((int)$d->iddocliquida > 0){
            insertaDetalleContableInverso($d->iddocliquida, $d->id);
        }else{
            insertaDetalleContable($d, $d->id);
        }
        //Actualización de pago de OT, en caso de que tenga OT
        if((int)$d->iddetpresup > 0 && (int)$d->iddetpagopresup > 0){
            $query = "UPDATE detpagopresup SET pagado = 1, origen = 1, idorigen = $d->id WHERE id = $d->iddetpagopresup";
            $db->doQuery($query);
            updateGastosOT($d->iddetpresup);
        }
    } elseif(in_array($d->tipotrans, $tentrada)){
        $cuenta_cliente = 0;
        $ctabco = (int)$db->getOneField("SELECT idcuentac FROM banco WHERE id = ".$d->idbanco);
        $monto = round(((float)$d->monto * (float)$d->tipocambio), 2);
        if($ctabco > 0){
            $query = "INSERT INTO detallecontable(origen, idorigen, idcuenta, debe, haber, conceptomayor) VALUES(";
            $query.= "1, ".$d->id.", ".$ctabco.", $monto, 0.00, '".$d->concepto."')";
            $db->doQuery($query);
        }
        if ($d->idrecibocli > 0) {
            if ($cuenta_cliente > 0) {
                $query = "INSERT INTO detallecontable(origen, idorigen, idcuenta, debe, haber, conceptomayor) 
                    VALUES(1, $d->id, $cuenta_cliente, 0.00, $monto, '$d->concepto')";
                $db->doQuery($query);
            } else {
                $tipo = "warning";
                $mensaje = "No se encontro cuenta de cliente, favor revisar.";
            }
        }
    }

    if((int)$d->iddocliquida > 0){
        $query = "UPDATE tranban SET iddetpresup = $d->iddetpresup, iddetpagopresup = $d->iddetpagopresup WHERE id = $d->iddocliquida";
        $db->doQuery($query);
    }

    if(strrpos(strtoupper($d->beneficiario), 'ANULA') !== FALSE || strrpos(strtoupper($d->concepto), 'ANULA') !== FALSE){
        if((int)$d->iddetpresup > 0 && (int)$d->iddetpagopresup > 0){
            $query = "UPDATE detpagopresup SET pagado = 0, origen = 1, idorigen = 0 WHERE id = $d->iddetpagopresup AND origen = 1 AND idorigen = $d->id";
            $db->doQuery($query);
        }
    }
});

$app->post('/uda', function() {
    $d = json_decode(file_get_contents('php://input'));
    $db = new dbcpm();
    
    $query = "UPDATE tranban SET monto = 0.00, fechaanula = '$d->fechaanulastr' WHERE id = $d->id";
    $db->doQuery($query);
});

$app->post('/d', function(){
    $d = json_decode(file_get_contents('php://input'));
    $db = new dbcpm();

    $antes = $db->getQuery("SELECT * FROM tranban WHERE id = ".$d->id)[0];

    $tran = $db->getQuery("SELECT tipotrans, numero, idbanco, iddetpresup, iddetpagopresup FROM tranban WHERE id = $d->id")[0];
    if(trim($tran->tipotrans) == 'C'){ $db->doQuery("UPDATE banco SET correlativo = $tran->numero WHERE id = $tran->idbanco"); }

	$db->doQuery("UPDATE reembolso SET idtranban = 0 WHERE idtranban = $d->id AND esrecprov = 0");
    $db->doQuery("UPDATE recibocli SET idtranban = 0 WHERE idtranban = $d->id");
    $db->doQuery("DELETE FROM doctotranban WHERE idtranban = $d->id");
    $db->doQuery("DELETE FROM detpagocompra WHERE idtranban = $d->id");
    $db->doQuery("DELETE FROM detallecontable WHERE origen = 1 AND idorigen = $d->id");
    $idreembolso = (int)$db->getOneField("SELECT a.id FROM reembolso a INNER JOIN dettranreem b ON b.idreembolso = a.id WHERE b.idtranban = $d->id");
    $db->doQuery("DELETE FROM dettranreem WHERE idtranban = $d->id");
    $db->doQuery("UPDATE reembolso SET pagado = 0 WHERE id = $idreembolso");
    $db->doQuery("DELETE FROM reclitran WHERE idtranban = $d->id");
    $db->doQuery("DELETE FROM tranban WHERE id = $d->id");

    if((int)$tran->iddetpresup > 0 && (int)$tran->iddetpagopresup > 0){
        $query = "UPDATE detpagopresup SET pagado = 0, origen = 1, idorigen = 0 WHERE id = $tran->iddetpagopresup AND origen = 1 AND idorigen = $d->id";
        $db->doQuery($query);
        updateGastosOT($tran->iddetpresup);
    }

    insertarBitacora($db, $d->id, 1, $d->idusuario, 'E', $antes);

});

$app->get('/aconciliar/:idbanco/:afecha/:qver', function($idbanco, $afecha, $qver){
    try{
        $db = new dbcpm();
        $query = "SELECT a.id, a.idbanco, CONCAT(b.nombre, ' (', b.nocuenta, ')') AS nombanco, a.tipotrans, a.numero, a.fecha, a.monto, ";
        $query.= "a.beneficiario, IF(a.anulado = 0, a.concepto, CONCAT('(ANULADO) ', a.concepto)) AS concepto, a.operado, a.anticipo, a.idbeneficiario, ";
        $query.= "a.origenbene, a.anulado, a.fechaanula, a.tipocambio, a.impreso, a.esnegociable, a.idproyecto ";
        $query.= "FROM tranban a INNER JOIN banco b ON b.id = a.idbanco ";
        $query.= "WHERE a.operado = $qver AND a.idbanco = ".$idbanco." ";
        $query.= $afecha != '0' ? "AND a.fecha <= '$afecha' " : "";
        $query.= "ORDER BY a.fecha, a.tipotrans, a.numero";
        print $db->doSelectASJson($query);
    }catch(Exception $e ){
        print json_encode([]);
    }
});

//Inicia Para impresión de cheques continuos
//Listar docunentos mediante correlativos
$app->get('/correlativodelal/:ndel/:nal/:idbanco', function($ndel,$nal,$idbanco){
    $d = json_decode(file_get_contents('php://input'));
    $db = new dbcpm();
    $query ="SELECT id , numero FROM tranban WHERE numero >= $ndel AND numero <= $nal AND tipotrans = 'C' AND idbanco = $idbanco AND impreso = 0 AND anulado = 0";
    print $db->doSelectASJson($query);
});

//Hace que el dato de impreso sea verdadero de los documentos listados
$app->post('/udoc', function(){
    $d = json_decode(file_get_contents('php://input'));
    $db = new dbcpm();
    $d->ndel = $d->ndel == '' ? 'NULL' : "'".$d->ndel."'";
    $d->nal = $d->nal == '' ? 'NULL' : "'".$d->nal."'";
    $d->idbanco = $d->idbanco == '' ? 'NULL' : "'".$d->idbanco."'";
    $db->doQuery("UPDATE tranban SET impreso = 1 WHERE numero >= $d->ndel AND numero <= $d->nal AND idbanco = $d->idbanco AND tipotrans= 'C'" );
});
//Fin de para impresion de cheques continuos

function getConceptoExtra($db, $iddetpagopresup){
    $conceptoext = '';
    $laot = '';
    if((int)$iddetpagopresup > 0){
        $laot = $db->getOneField("SELECT CONCAT(b.idpresupuesto, '-', b.correlativo) FROM detpagopresup a INNER JOIN detpresupuesto b ON b.id = a.iddetpresup WHERE a.id = $iddetpagopresup");
    }

    if($conceptoext != ''){ $conceptoext.= ' - '; }
    $conceptoext.= $laot != '' ? ('OT: '.$laot) : '';

    return $conceptoext;
}

/*
function getFieldInfo($db, $formato, $field){
    $query = "SELECT formato, campo, superior, izquierda, ancho, alto, tamletra AS tamanioletra, tipoletra, ajustelinea AS ajustedelinea, NULL AS valor ";
    $query.= "FROM etiqueta ";
    $query.= "WHERE formato = '$formato' AND campo = '$field'";
    $info = $db->getQuery($query);
    if(count($info) > 0){
        $info = $info[0];
    } else {
        $info = null;
    }
    return $info;
}
*/

function getInfoCheque($db, $idtran, $idusr) {
    $n2l = new NumberToLetterConverter();

    $query = "SELECT CONCAT(a.numero, '/', b.siglas) AS numero, CONCAT('Guatemala, ', DAY(a.fecha), ' de ', (SELECT LOWER(nombre) FROM mes WHERE id = MONTH(a.fecha)), ' de ', YEAR(a.fecha)) AS fecha, ";
    $query.= "FORMAT(a.monto, 2) AS monto, a.monto AS numMonto, a.beneficiario, '' AS montoEnLetras, b.siglas AS banco, d.abreviatura AS empresa, e.formato, e.impresora, a.concepto, a.montooriginal, a.isr, a.montocalcisr, a.retisr, ";
    $query.= "a.iddetpagopresup, a.iddetpresup, a.esnegociable, e.pagewidth, e.pageheight, e.papel, (SELECT UPPER(TRIM(iniciales)) FROM usuario WHERE id = $idusr) AS hechopor ";
    $query.= "FROM tranban a INNER JOIN banco b ON b.id = a.idbanco INNER JOIN moneda c ON c.id = b.idmoneda INNER JOIN empresa d ON d.id = b.idempresa ";
    $query.= "LEFT JOIN tipoimpresioncheque e ON e.id = b.idtipoimpresion ";
    $query.= "WHERE a.id = $idtran";
    $cheque = $db->getQuery($query)[0];
    $cheque->montoEnLetras = $n2l->to_word_int($cheque->numMonto);
    $cheque->concepto.= '. '.getConceptoExtra($db, $cheque->iddetpagopresup);
    $cheque->concepto = trim($cheque->concepto);

    $campos = [];
    foreach($cheque as $key => $value){ $campos[] = $key; }

    $query = "SELECT b.codigo, b.nombrecta AS cuenta, ";
    $query.= "IF(a.debe <> 0, FORMAT(a.debe, 2), '') AS debe, ";
    $query.= "IF(a.haber <> 0, FORMAT(a.haber, 2), '') AS haber ";
    $query.= "FROM detallecontable a INNER JOIN cuentac b ON b.id = a.idcuenta WHERE a.origen = 1 AND a.idorigen = ".$idtran." ORDER BY a.debe DESC";
    $detcont = $db->getQuery($query);

    $camposdetcont = [];
    if(count($detcont) > 0){
        foreach($detcont[0] as $key => $value){ $camposdetcont[] = $key; }
    }

    $query = "SELECT '' AS codigo, 'TOTALES' AS cuenta, FORMAT(SUM(a.debe), 2) AS debe, FORMAT(SUM(a.haber), 2) AS haber ";
    $query.= "FROM detallecontable a INNER JOIN cuentac b ON b.id = a.idcuenta WHERE a.origen = 1 AND a.idorigen = ".$idtran;
    $totdet = $db->getQuery($query)[0];
    array_push($detcont, $totdet);

    $cheque->detallecontable = $detcont;    

    $cntCampos = count($campos);
    for($i = 0; $i < $cntCampos; $i++){
        $campo = $campos[$i];
        $info = $db->getFieldInfo($cheque->formato, $campo);
        if($info){
            $info->valor = $cheque->{$campo};
            $cheque->{$campo} = $info;
        }        
    }

    $cntCamposDetCont = count($camposdetcont);
    $cntDetCont = count($cheque->detallecontable);
    for($i = 0; $i < $cntDetCont; $i++){
        $ld = $cheque->detallecontable[$i];
        for($j = 0; $j < $cntCamposDetCont; $j++){
            $campo = $camposdetcont[$j];
            $info = $db->getFieldInfo($cheque->formato, $campo);
            if($info){
                $info->valor = $ld->{$campo};
                $ld->{$campo} = $info;
            }
        }
    }


    return $cheque;
}

$app->get('/prntinfochq/:idtran/:idusr', function($idtran, $idusr){
    $db = new dbcpm();
    $cheques[] = getInfoCheque($db, $idtran, $idusr);
    print json_encode($cheques);
});

$app->get('/prntchqcont/:idbanco/:del/:al/:idusr', function($idbanco, $del, $al, $idusr){
    $db = new dbcpm();
    $cheques = [];
    $query = "SELECT id FROM tranban WHERE tipotrans = 'C' AND idbanco = $idbanco and numero >= $del and numero <= $al ORDER BY numero";
    $idstran = $db->getQuery($query);
    $cntIdsTran = count($idstran);
    for($i = 0; $i < $cntIdsTran; $i++){
        $cheques[] = getInfoCheque($db, $idstran[$i]->id, $idusr);
    }
    print json_encode($cheques);
});

$app->post('/o', function(){
    $d = json_decode(file_get_contents('php://input'));
    $db = new dbcpm();
    $db->doQuery("UPDATE tranban SET operado = ".$d->operado.", fechaoperado = '$d->foperado' WHERE id = ".$d->id);
});

$app->post('/anula', function(){
    $d = json_decode(file_get_contents('php://input'));
    $db = new dbcpm();
    $db->doQuery("UPDATE tranban SET idrazonanulacion = ".$d->idrazonanulacion.", anulado = 1, fechaanula = '".$d->fechaanulastr."' WHERE id = ".$d->id);
    $db->doQuery("UPDATE detallecontable SET anulado = 1 WHERE origen = 1 AND idorigen = ".$d->id);
	$db->doQuery("DELETE FROM detpagocompra WHERE idtranban = ".$d->id);
	$db->doQuery("UPDATE reembolso SET idtranban = 0 WHERE idtranban = ".$d->id);

    $tran = $db->getQuery("SELECT iddetpresup, iddetpagopresup FROM tranban WHERE id = $d->id")[0];
    if((int)$tran->iddetpresup > 0 && (int)$tran->iddetpagopresup > 0){
        $query = "UPDATE detpagopresup SET pagado = 0, origen = 1, idorigen = 0 WHERE id = $tran->iddetpagopresup AND origen = 1 AND idorigen = $d->id";
        $db->doQuery($query);
        updateGastosOT($tran->iddetpresup);
    }
});

$app->get('/lstbeneficiarios', function(){
    $db = new dbcpm();
    $query = "SELECT id, CONCAT(nit, ' (', nombre, ')') AS beneficiario, chequesa, 1 AS dedonde, concepto, CONVERT(retensionisr, UNSIGNED) AS retieneisr, nit, 'Proveedor(es)' AS grupo FROM proveedor WHERE debaja = 0 UNION ALL ";
    $query.= "SELECT id, CONCAT(nit, ' (', nombre, ')') AS beneficiario, nombre AS chequesa, 2 AS dedonde, concepto, 0 AS retieneisr, nit, 'Beneficiario(s)' AS grupo FROM beneficiario ";
    $query.= "ORDER BY 4, 2";
    print $db->doSelectASJson($query);
});

$app->get('/lstproveedores', function(){
    $db = new dbcpm();
    $query = "SELECT id, CONCAT(nit, ' (', nombre, ')') AS beneficiario, chequesa, 1 AS dedonde, concepto, CONVERT(retensionisr, UNSIGNED) AS retieneisr, nit, 'Proveedor(es)' AS grupo FROM proveedor ";
    $query.= "ORDER BY 2";
    print $db->doSelectASJson($query);
});

$app->get('/factcomp/:idproveedor/:idtranban', function($idproveedor, $idtranban){
    $db = new dbcpm();
    $idmoneda = (int)$db->getOneField("SELECT b.idmoneda FROM tranban a INNER JOIN banco b ON b.id = a.idbanco WHERE a.id = $idtranban");
    $idempresa = (int)$db->getOneField("SELECT b.idempresa FROM tranban a INNER JOIN banco b ON b.id = a.idbanco WHERE a.id = $idtranban");
    $query = "SELECT a.id, a.idempresa, a.idproveedor, b.nombre AS proveedor, a.serie, a.documento, a.fechapago, a.conceptomayor, a.subtotal, a.totfact, ";
    $query.= "IFNULL(c.montopagado, 0.00) AS montopagado, (a.totfact - (a.isr + IFNULL(c.montopagado, 0.00))) AS saldo, ";
    $query.= "CONCAT(a.serie, ' ', a.documento, ' - Total: ', (a.totfact - a.isr), ' - Pendiente: ', (a.totfact - (a.isr + IFNULL(c.montopagado, 0.00)))) AS cadena, ";
    $query.= "a.fechafactura ";
    $query.= "FROM compra a LEFT JOIN proveedor b ON b.id = a.idproveedor LEFT JOIN (";
    $query.= "SELECT idcompra, SUM(monto) AS montopagado FROM detpagocompra GROUP BY idcompra) c ON a.id = c.idcompra ";
    $query.= "WHERE (a.totfact - (a.isr + IFNULL(c.montopagado, 0.00))) > 0.00 AND a.idempresa = $idempresa AND a.idproveedor = ".$idproveedor." AND a.idmoneda = $idmoneda AND a.alcontado = 0 ";
    $query.= "ORDER BY a.serie, a.documento";
    //echo $query;
    print $db->doSelectASJson($query);
});

$app->get('/reem/:idbene', function($idbene){
    $db = new dbcpm();
    $query = "SELECT 
                a.id,
                CONCAT(b.desctiporeembolso,
                        ' - No. ',
                        LPAD(a.id, 5, '0'),
                        ' - ',
                        DATE_FORMAT(a.finicio, '%d/%m/%Y'),
                        ' - ',
                        c.nombre,
                        ' - Q ',
                        IF(ISNULL(d.totreembolso),
                            0.00,
                            d.totreembolso), ' SALDO - Q ',
                IFNULL(d.totreembolso, 0.00) - IFNULL(e.totpagado, 0.00)) AS cadena,
                a.finicio AS fechafactura,
                'REE' AS serie,
                a.id AS documento,
                IF(ISNULL(d.totreembolso),
                    0.00,
                    d.totreembolso) AS totfact,
                IFNULL(d.totreembolso, 0.00) - IFNULL(e.totpagado, 0.00) AS saldo
            FROM
                reembolso a
                    INNER JOIN
                tiporeembolso b ON b.id = a.idtiporeembolso
                    INNER JOIN
                beneficiario c ON c.id = a.idbeneficiario
                    LEFT JOIN
                (SELECT 
                    idreembolso, SUM(totfact) AS totreembolso
                FROM
                    compra
                WHERE
                    idreembolso > 0
                GROUP BY idreembolso) d ON a.id = d.idreembolso
                    LEFT JOIN
                (SELECT 
                    idreembolso, SUM(monto) AS totpagado
                FROM
                    dettranreem
                GROUP BY idreembolso) e ON a.id = e.idreembolso
            WHERE
                (a.idtranban = 0 AND pagado = 0)
                    AND a.idbeneficiario = $idbene
            ORDER BY a.id";
    print $db->doSelectASJson($query);
});

//API Documentos de soporte
$app->get('/lstdocsop/:idtran', function($idtran){
    $db = new dbcpm();
    $conn = $db->getConn();
    $query = "SELECT a.id, a.idtranban, a.idtipodoc, b.desctipodoc, a.documento, a.fechadoc, a.monto, a.serie, a.iddocto ";
    $query.= "FROM doctotranban a INNER JOIN tipodocsoptranban b ON b.id = a.idtipodoc ";
    $query.= "WHERE a.idtranban = ".$idtran." ";
    $query.= "ORDER BY a.fechadoc DESC";
    $data = $conn->query($query)->fetchAll(5);
    print json_encode($data);
});

$app->get('/getdocsop/:iddoc', function($iddoc){
    $db = new dbcpm();
    $conn = $db->getConn();
    $query = "SELECT a.id, a.idtranban, a.idtipodoc, b.desctipodoc, a.documento, a.fechadoc, a.monto, a.serie, a.iddocto ";
    $query.= "FROM doctotranban a INNER JOIN tipodocsoptranban b ON b.id = a.idtipodoc ";
    $query.= "WHERE a.id = ".$iddoc;
    $data = $conn->query($query)->fetchAll(5);
    print json_encode($data);
});

$app->get('/getsumdocssop/:idtranban', function($idtranban){
    $db = new dbcpm();
    $conn = $db->getConn();
    $query = "SELECT SUM(monto) AS totMonto FROM doctotranban WHERE idtranban = ".$idtranban;
    $data = $conn->query($query)->fetchColumn(0);
    print json_encode(['totmonto' => $data]);
});

function cierreReembolso($db, $d){
    $estatus = (int)$db->getOneField("SELECT estatus FROM reembolso WHERE id = ".$d->iddocto);
    $total = (int) $db->getOneField("SELECT SUM(totfact) FROM compra WHERE idreembolso = $d->iddocto");
    if($estatus == 2){
        $query = "UPDATE reembolso SET idtranban = ".$d->idtranban." WHERE id = ".$d->iddocto;
        $db->doQuery($query);
    }else{
        $query = "UPDATE reembolso SET estatus = 2, idtranban = ".$d->idtranban.", ffin = NOW() WHERE id = ".$d->iddocto;
        $db->doQuery($query);
        $query = "INSERT INTO detallecontable (origen, idorigen, idcuenta, debe, haber, conceptomayor) ";
        $query.= "SELECT 5 AS origen, a.idreembolso AS idorigen, b.idcuenta, b.debe, b.haber, b.conceptomayor ";
        $query.= "FROM compra a INNER JOIN detallecontable b ON a.id = b.idorigen AND b.origen = 2 INNER JOIN cuentac d ON d.id = b.idcuenta WHERE a.idreembolso = ".$d->iddocto." ";
        $query.= "ORDER BY b.idorigen, d.precedencia DESC, d.nombrecta";
        $db->doQuery($query);
        $ctaporliquidar = (int)$db->getOneField("SELECT idcuentac FROM detcontempresa WHERE idempresa = ".$d->idempresa." AND idtipoconfig = 5");
        if($ctaporliquidar > 0){
            $query = "SELECT SUM(b.debe) AS debe FROM compra a INNER JOIN detallecontable b ON a.id = b.idorigen AND b.origen = 2 WHERE a.idreembolso = ".$d->iddocto;
            $haber = (float)$db->getOneField($query);
            $query = "SELECT SUM(b.haber) AS haber FROM compra a INNER JOIN detallecontable b ON a.id = b.idorigen AND b.origen = 2 WHERE a.idreembolso = ".$d->iddocto;
            $restar = (float)$db->getOneField($query);
            $query = "INSERT INTO detallecontable (origen, idorigen, idcuenta, debe, haber, conceptomayor) VALUES(";
            $query.= "5, ".$d->iddocto.", ".$ctaporliquidar.", 0.00, ".round(($haber - $restar),2).", 'Reembolso No. ".$d->iddocto."'";
            $query.= ")";
            $db->doQuery($query);
        }

    }

    if($total - getTotPagado($d->iddocto, $db) <= 0.00) {
        $query = "UPDATE reembolso SET pagado = 1 WHERE id = $d->iddocto";
        $db->doQuery($query);
    }

}

function getTotPagado ($idreembolso, $db) {
    $query = "SELECT IFNULL(SUM(monto), 0.00) AS monto FROM dettranreem WHERE idreembolso = $idreembolso";
    $pagado = (float)$db->getOneField($query);
    return $pagado;
}

function setFacturaPagada($db, $d){

    $query = "SELECT (a.totfact - IF(ISNULL(c.montopagado), 0.00, c.montopagado)) AS saldo FROM compra a ";
    $query.= "LEFT JOIN (SELECT idcompra, SUM(monto) AS montopagado FROM detpagocompra GROUP BY idcompra) c ON a.id = c.idcompra ";
    $query.= "WHERE a.id = $d->iddocto LIMIT 1 ";

    $haypendiente = (float)$db->getOneField($query) > 0.00;
    if(!$haypendiente){
        $query = "UPDATE tranban SET fechaliquida = '$d->fechaliquidastr' WHERE id = $d->idtranban";
        $db->doQuery($query);
    }
}

$app->post('/cd', function(){
    $d = json_decode(file_get_contents('php://input'));
    $db = new dbcpm();
    $query = "INSERT INTO doctotranban(idtranban, idtipodoc, documento, fechadoc, monto, serie, iddocto) ";
    $query.= "VALUES(".$d->idtranban.", ".$d->idtipodoc.", ".$d->documento.", '".$d->fechadocstr."', ".$d->monto.", '".$d->serie."', ".$d->iddocto.")";
    $db->doQuery($query);
    $tipodoc = (int)$d->idtipodoc;

    switch(true){
        case in_array($tipodoc, array(1, 3)):
            if($d->fechaliquidastr != ''){
                //Inserta abono a la factura
                $query = "INSERT INTO detpagocompra (idcompra, idtranban, monto) VALUES(".$d->iddocto.", ".$d->idtranban.", ".$d->monto.")";
                $db->doQuery($query);
                //Inserta la tercera partida contable...
                //Origen = 9 -> liquidaciones de cheques
                $query = "UPDATE tranban SET fechaliquida = '$d->fechaliquidastr' WHERE id = $d->idtranban";                
                $db->doQuery($query);
                //La tercera partida no va en SAYET
                /*
                $idempresa = (int)$db->getOneField("SELECT b.idempresa FROM tranban a INNER JOIN banco b ON b.id = a.idbanco WHERE a.id = ".$d->idtranban);
                $cxp = (int)$db->getOneField("SELECT idcuentac FROM detcontempresa WHERE idempresa = ".$idempresa." AND idtipoconfig = 6");
                $cxc = (int)$db->getOneField("SELECT idcuentac FROM detcontempresa WHERE idempresa = ".$idempresa." AND idtipoconfig = 7");
                $tc = (float)$db->getOneField("SELECT tipocambio FROM tranban WHERE id = $d->idtranban");
                $tcf = (float)$db->getOneField("SELECT tipocambio FROM compra WHERE id = $d->iddocto");
                $cdc = 0;

                $montoSegunCompra = round(($d->monto * $tcf), 2);
                $montoSegunTransaccion = round(($d->monto * $tc), 2);

                $diferencial = round(($montoSegunCompra - $montoSegunTransaccion), 2);

                if($diferencial < 0){ $cdc = (int)$db->getOneField("SELECT idcuentac FROM detcontempresa WHERE idempresa = ".$idempresa." AND idtipoconfig = 10"); }
                if($diferencial > 0){ $cdc = (int)$db->getOneField("SELECT idcuentac FROM detcontempresa WHERE idempresa = ".$idempresa." AND idtipoconfig = 11"); }

                if($cxp > 0){
                    $query = "INSERT INTO detallecontable (origen, idorigen, idcuenta, debe, haber, conceptomayor) VALUES(";
                    $query.= "9, ".$d->idtranban.", ".$cxp.", ".$montoSegunCompra.", 0.00, 'Pago de factura ".$d->serie." ".$d->documento."'";
                    $query.= ")";
                    $db->doQuery($query);
                }

                if($cdc > 0 && $diferencial != 0){
                    $query = "INSERT INTO detallecontable (origen, idorigen, idcuenta, debe, haber, conceptomayor) VALUES(";
                    $query.= "9, ".$d->idtranban.", ".$cdc.", ";
                    $query.= ($diferencial < 0 ? abs($diferencial) : "0.00").", ".($diferencial > 0 ? abs($diferencial) : "0.00").", ";
                    $query.= "'Pago de factura ".$d->serie." ".$d->documento."'";
                    $query.= ")";
                    $db->doQuery($query);
                }

                if($cxc > 0){
                    $query = "INSERT INTO detallecontable (origen, idorigen, idcuenta, debe, haber, conceptomayor) VALUES(";
                    $query.= "9, ".$d->idtranban.", ".$cxc.", 0.00, ".$montoSegunTransaccion.", 'Pago de factura ".$d->serie." ".$d->documento."'";
                    $query.= ")";
                    $db->doQuery($query);
                }
                */
            }
            break;
        case in_array($tipodoc, array(2, 4)):
            if($d->fechaliquidastr != ''){
                $query = "UPDATE tranban SET fechaliquida = '$d->fechaliquidastr' WHERE id = $d->idtranban";                
                $db->doQuery($query);
            }

            $query = "INSERT INTO dettranreem (idtranban, idreembolso, monto) VALUES ($d->idtranban, $d->iddocto, $d->monto)";
            $db->doQuery($query);

            cierreReembolso($db, $d);
            break;
    };
});

$app->post('/ud', function(){
    $d = json_decode(file_get_contents('php://input'));
    $db = new dbcpm();
    $db->doQuery("UPDATE dettranreem SET monto = $d->monto WHERE idtranban = $d->idtranban");
    $db->doQuery("UPDATE doctotranban SET monto = $d->monto WHERE id = ".$d->id);
    $db->doQuery("UPDATE dettranreem SET monto = $d->monto WHERE id = ".$d->id);

    $query = "SELECT (a.totfact - IF(ISNULL(c.montopagado), 0.00, c.montopagado)) AS saldo FROM compra a ";
    $query.= "LEFT JOIN (SELECT idcompra, SUM(monto) AS montopagado FROM detpagocompra GROUP BY idcompra) c ON a.id = c.idcompra ";
    $query.= "WHERE a.id = $d->iddocto LIMIT 1 ";

    $haypendiente = (float)$db->getOneField($query) > 0.00;
    if(!$haypendiente){
        $db->doQuery($query);
    }else {
        //Poner como pagada la factura si su saldo es 0.00
        setFacturaPagada($db, $d);
    }
});

$app->post('/dd', function(){
    $d = json_decode(file_get_contents('php://input'));
    $db = new dbcpm();
    $db->doQuery("DELETE FROM dettranreem WHERE idtranban = $d->idtranban");
    $db->doQuery("DELETE FROM doctotranban WHERE id = ".$d->id);
    $db->doQuery("DELETE FROM detpagocompra WHERE idcompra = ".$d->iddocto);

    $query = "SELECT (a.totfact - IF(ISNULL(c.montopagado), 0.00, c.montopagado)) AS saldo FROM compra a ";
    $query.= "LEFT JOIN (SELECT idcompra, SUM(monto) AS montopagado FROM detpagocompra GROUP BY idcompra) c ON a.id = c.idcompra ";
    $query.= "WHERE a.id = $d->iddocto LIMIT 1 ";

    $haypendiente = (float)$db->getOneField($query) > 0.00;
    if(!$haypendiente){
        $db->doQuery($query);
    }
});

$app->get('/lstcompras/:idtranban', function($idtranban){
    $db = new dbcpm();
    $query = "SELECT a.id, a.idproveedor, CONCAT(c.nombre, ' (', c.nit, ')') AS proveedor, CONCAT(e.siglas, '-', a.serie, '-', a.documento) AS factura, DATE_FORMAT(a.fechafactura, '%d/%m/%Y') AS fechafactura, ";
    $query.= "d.simbolo AS moneda, a.totfact, a.noafecto, a.subtotal, a.iva, a.isr, a.idp ";
    $query.= "FROM compra a INNER JOIN doctotranban b ON a.id = b.iddocto INNER JOIN proveedor c ON c.id = a.idproveedor INNER JOIN moneda d ON d.id = a.idmoneda INNER JOIN tipofactura e ON e.id = a.idtipofactura ";
    $query.= "WHERE b.idtipodoc = 1 AND b.idtranban = $idtranban ";
    $query.= "ORDER BY c.nombre, a.fechafactura";
    print $db->doSelectASJson($query);
});

//API de reportería
$app->post('/rptcorrch', function(){
    $d = json_decode(file_get_contents('php://input'));
    $db = new dbcpm();
    $conn = $db->getConn();

    $fBco = "AND b.id = ".$d->idbanco." ";
    $fDel = "AND a.fecha >= '".$d->fdelstr."' ";
    $fAl = "AND a.fecha <= '".$d->falstr."' ";

    $query = "SELECT b.id AS idbanco, b.nombre AS banco, a.numero, a.fecha, a.beneficiario, a.concepto, a.monto ";
    $query.= "FROM tranban a INNER JOIN banco b ON b.id = a.idbanco ";
    $query.= "WHERE a.tipotrans = 'C' AND b.idempresa = ".$d->idempresa." ";
    $query.= (int)$d->idbanco > 0 ? $fBco : "";
    $query.= $d->fdelstr != '' ? $fDel : "";
    $query.= $d->falstr != '' ? $fAl : "";
    $query.= "ORDER BY b.nombre, a.numero, a.fecha";
    $data = $conn->query($query)->fetchAll(5);
    print json_encode($data);
});

$app->post('/rptdocscircula', function(){
    $d = json_decode(file_get_contents('php://input'));
    $db = new dbcpm();

    $documentos = new stdclass();

    $query = "SELECT a.nombre, a.nocuenta, b.simbolo AS moneda, 0.00 AS totcirculacion, DATE_FORMAT(NOW(), '%d/%m/%Y') AS fecha, DATE_FORMAT(NOW(), '%H:%i') AS hora, ";
    $query.= "c.nomempresa AS empresa, c.abreviatura AS abreviaempre ";
    $query.= "FROM banco a INNER JOIN moneda b ON b.id = a.idmoneda INNER JOIN empresa c ON c.id = a.idempresa ";
    $query.= "WHERE a.id = $d->idbanco";
    $documentos->generales = $db->getQuery($query)[0];
    
    $query = "SELECT b.id AS idbanco, b.nombre AS banco, c.abreviatura, c.descripcion, DATE_FORMAT(a.fecha, '%d/%m/%Y') AS fecha, a.numero, a.beneficiario, ";
    $query.= "a.concepto, FORMAT(a.monto, 2) AS monto, IFNULL(a.numban, '') AS numban ";
    $query.= "FROM tranban a INNER JOIN banco b ON b.id = a.idbanco INNER JOIN tipomovtranban c ON c.abreviatura = a.tipotrans ";
    $query.= "WHERE a.operado = 0 AND b.idempresa = $d->idempresa AND a.idbanco = $d->idbanco AND a.fecha <= '$d->falstr' ";
    $query.= "ORDER BY a.fecha, a.tipotrans, a.numero";
    $documentos->circulacion = $db->getQuery($query);

    $query = "SELECT FORMAT(SUM(a.monto), 2) ";
    $query.= "FROM tranban a INNER JOIN banco b ON b.id = a.idbanco INNER JOIN tipomovtranban c ON c.abreviatura = a.tipotrans ";
    $query.= "WHERE a.operado = 0 AND b.idempresa = $d->idempresa AND a.idbanco = $d->idbanco AND a.fecha <= '$d->falstr' ";
    $documentos->generales->totcirculacion = $db->getOneField($query);

    print json_encode($documentos);
});
/*
//Esta es la original
$app->get('/imprimir/:idtran', function($idtran){
    $db = new dbcpm();

    $query = "SELECT CONCAT('P', YEAR(b.fecha), LPAD(MONTH(b.fecha), 2, '0'), LPAD(DAY(b.fecha), 2, '0'), LPAD(1, 2, '0'), LPAD(b.id, 7, '0')) AS poliza, DATE_FORMAT(b.fecha, '%d/%m/%Y') AS fecha, ";
    $query.= "CONCAT(d.descripcion, ' No. ', b.numero, ' del ', c.nombre) AS referencia, b.concepto, b.id, 1 AS origen, e.simbolo AS moneda, FORMAT(b.monto, 2) AS monto, FORMAT(b.tipocambio, 4) AS tipocambio, ";
    $query.= "CONCAT(f.nomempresa, ' (', f.abreviatura, ')') AS empresa, b.beneficiario ";
    $query.= "FROM tranban b INNER JOIN banco c ON c.id = b.idbanco INNER JOIN tipomovtranban d ON d.abreviatura = b.tipotrans INNER JOIN moneda e ON e.id = c.idmoneda INNER JOIN empresa f ON f.id = c.idempresa ";
    $query.= "WHERE b.id = $idtran";
    //print $query;
    $tran = $db->getQuery($query);

    $query = "SELECT b.codigo, b.nombrecta, FORMAT(a.debe, 2) AS debe, FORMAT(a.haber, 2) AS haber, 0 AS estotal ";
    $query.= "FROM detallecontable a INNER JOIN cuentac b ON b.id = a.idcuenta ";
    $query.= "WHERE a.activada = 1 AND a.anulado = 0 AND a.origen = 1 AND a.idorigen = $idtran ";
    $query.= "ORDER BY a.debe DESC, b.nombrecta";
    //print $query;
    $tran[0]->detcont = $db->getQuery($query);

    if(count($tran[0]->detcont) > 0){
        $query = "SELECT 0 AS codigo, 'TOTALES:' AS nombrecta, FORMAT(SUM(a.debe), 2) AS debe, FORMAT(SUM(a.haber), 2) AS haber, 1 AS estotal ";
        $query.= "FROM detallecontable a INNER JOIN cuentac b ON b.id = a.idcuenta ";
        $query.= "WHERE a.activada = 1 AND a.anulado = 0 AND a.origen = 1 AND a.idorigen = $idtran ";
        $query.= "GROUP BY a.origen, a.idorigen";
        //print $query;
        $sum = $db->getQuery($query);
        array_push($tran[0]->detcont, $sum[0]);
    }

    print json_encode($tran[0]);
});
*/

//Realizada por Rony Coyote
$app->get('/imprimir/:idtran', function($idtran){
    $db = new dbcpm();

    /* $query = "SELECT CONCAT('P', YEAR(b.fecha), LPAD(MONTH(b.fecha), 2, '0'), LPAD(DAY(b.fecha), 2, '0'), LPAD(1, 2, '0'), LPAD(b.id, 7, '0')) AS poliza, DATE_FORMAT(b.fecha, '%d/%m/%Y') AS fecha, ";
    $query.= "CONCAT(d.descripcion, ' No. ', b.numero, ' del ', c.nombre) AS referencia, b.concepto, b.id, 1 AS origen, e.simbolo AS moneda, FORMAT(b.monto, 2) AS monto, FORMAT(b.tipocambio, 4) AS tipocambio, ";
    $query.= "CONCAT(f.nomempresa, ' (', f.abreviatura, ')') AS empresa, b.beneficiario, ab.fechadoc, ac.desctipodoc, ab.serie, ab.documento , ab.monto AS monttb  ";
    $query.= "FROM tranban b INNER JOIN banco c ON c.id = b.idbanco INNER JOIN tipomovtranban d ON d.abreviatura = b.tipotrans INNER JOIN moneda e ON e.id = c.idmoneda INNER JOIN empresa f ON f.id = c.idempresa  ";
    //$query.= "INNER JOIN doctotranban ab ON ab.idtranban=b.id INNER JOIN  tipodocsoptranban ac ON ac.id=ab.idtipodoc ";
    $query.= "WHERE b.id = $idtran";*/

    $query = "SELECT CONCAT('P', YEAR(b.fecha), LPAD(MONTH(b.fecha), 2, '0'), LPAD(DAY(b.fecha), 2, '0'), LPAD(1, 2, '0'), LPAD(b.id, 7, '0')) AS poliza, DATE_FORMAT(b.fecha, '%d/%m/%Y') AS fecha, ";
    $query.= "CONCAT(d.descripcion, ' No. ', b.numero, ' del ', c.nombre) AS referencia, b.concepto, b.id, 1 AS origen, e.simbolo AS moneda, FORMAT(b.monto, 2) AS monto, FORMAT(b.tipocambio, 4) AS tipocambio, ";
    $query.= "CONCAT(f.nomempresa, ' (', f.abreviatura, ')') AS empresa, b.beneficiario  ";
    $query.= "FROM tranban b INNER JOIN banco c ON c.id = b.idbanco INNER JOIN tipomovtranban d ON d.abreviatura = b.tipotrans INNER JOIN moneda e ON e.id = c.idmoneda INNER JOIN empresa f ON f.id = c.idempresa  ";
    $query.= "WHERE b.id = $idtran";
    //print $query;
    $tran = $db->getQuery($query);

    $query = "
        SELECT 0 AS oby, serie, documento, DATE_FORMAT(fechadoc, '%d/%m/%Y') AS fechadoc, FORMAT(monto, 2) AS monto FROM doctotranban 
        WHERE idtranban = $idtran
        UNION
        SELECT 1 AS oby, '' AS serie, '' AS documento, 'Total:' AS fechadoc, FORMAT(SUM(monto), 2) AS monto
        FROM doctotranban 
        WHERE idtranban = $idtran
        ORDER BY 1, fechadoc";
    $tran[0]->docsop = $db->getQuery($query);

    $query = "SELECT b.codigo, b.nombrecta, FORMAT(a.debe, 2) AS debe, FORMAT(a.haber, 2) AS haber, 0 AS estotal ";
    $query.= "FROM detallecontable a INNER JOIN cuentac b ON b.id = a.idcuenta ";
    $query.= "WHERE a.activada = 1 AND a.anulado = 0 AND a.origen = 1 AND a.idorigen = $idtran ";
    $query.= "ORDER BY a.debe DESC, b.nombrecta";
    //print $query;
    $tran[0]->detcont = $db->getQuery($query);

    $query = " SELECT  a.id AS idrec, a.fecha, b.nombre AS cliente, c.numero, e.nombre, f.simbolo, FORMAT(c.monto, 2) AS monto, a.idempresa, d.razon, c.tipotrans, c.id ";
    $query.= " FROM recibocli a INNER JOIN cliente b ON b.id = a.idcliente LEFT JOIN tranban c ON c.id = a.idtranban LEFT JOIN razonanulacion d ON d.id = a.idrazonanulacion  ";
    $query.= " LEFT JOIN banco e ON e.id = c.idbanco LEFT JOIN moneda f ON f.id = e.idmoneda  ";
    $query.= " WHERE c.id=$idtran ";
    $tran[0]->reccont =$db->getQuery($query);

    if (empty($tran[0]->reccont)) {
        $query = "SELECT CONCAT(a.serie, '-', IFNULL(h.seriea, h.serieb)) AS idrec, a.fecha, IFNULL(IFNULL(b.nombre, c.nombre), 'Clientes Varios') AS cliente, 
        e.numero, f.nombre, g.simbolo, FORMAT(e.monto, 2) AS monto, a.idempresa, NULL AS razon, e.tipotrans, e.id 
        FROM recibocli a LEFT JOIN cliente b ON a.idcliente = b.id AND a.idcliente > 0 
        LEFT JOIN (SELECT nombre, nit FROM factura GROUP BY nit) c ON c.nit = a.nit AND a.nit != 'CF' INNER JOIN reclitran d ON a.id = d.idrecibocli 
        INNER JOIN tranban e ON d.idtranban = e.id INNER JOIN banco f ON e.idbanco = f.id INNER JOIN moneda g ON f.idmoneda = g.id 
        INNER JOIN serierecli h ON h.idrecibocli = a.id 
        WHERE e.id = $idtran GROUP BY a.id";
        $tran[0]->reccont = $db->getQuery($query);
    }

    $query = " SELECT a.idfactura, a.idrecibocli, d.siglas, b.serie, b.numero, b.fecha, c.simbolo, FORMAT(b.total, 2) AS total, FORMAT(a.monto, 2) AS monto, a.interes ";
    $query.= "FROM detcobroventa a INNER JOIN factura b ON b.id = a.idfactura INNER JOIN moneda c ON c.id = b.idmoneda INNER JOIN tipofactura d ON d.id = b.idtipofactura ";
    $query.= "INNER JOIN recibocli n ON n.id = a.idrecibocli LEFT JOIN tranban m ON m.id = n.idtranban ";
    $query.= "WHERE m.id=$idtran ";
    $tran[0]->facrec =$db->getQuery($query);

    if (empty($tran[0]->facrec)) {
        $query = "SELECT CONCAT(b.serieadmin, '-', b.numeroadmin) AS idfactura, a.idrecibocli, d.siglas, b.serie, b.numero, b.fecha, c.simbolo, 
        FORMAT(b.total, 2) AS total, FORMAT(a.monto, 2) AS monto, a.interes 
        FROM detcobroventa a INNER JOIN factura b ON a.idfactura = b.id INNER JOIN moneda c ON b.idmonedafact = c.id INNER JOIN tipofactura d ON b.idtipofactura = d.id 
        INNER JOIN recibocli e ON a.idrecibocli = e.id INNER JOIN reclitran f ON f.idrecibocli = e.id 
        WHERE f.idtranban = $idtran";
        $tran[0]->facrec = $db->getQuery($query);
    }

    if(count($tran[0]->detcont) > 0){
        $query = "SELECT 0 AS codigo, 'TOTALES:' AS nombrecta, FORMAT(SUM(a.debe), 2) AS debe, FORMAT(SUM(a.haber), 2) AS haber, 1 AS estotal ";
        $query.= "FROM detallecontable a INNER JOIN cuentac b ON b.id = a.idcuenta ";
        $query.= "WHERE a.activada = 1 AND a.anulado = 0 AND a.origen = 1 AND a.idorigen = $idtran ";
        $query.= "GROUP BY a.origen, a.idorigen";
        //print $query;
        $sum = $db->getQuery($query);
        array_push($tran[0]->detcont, $sum[0]);
    }
    print json_encode($tran[0]);

});
//Fin de realizada por Rony Coyote

$app->post('/existe', function(){
    $d = json_decode(file_get_contents('php://input'));
    $db = new dbcpm();
    $query = "SELECT COUNT(*) FROM tranban WHERE idbanco = $d->idbanco AND tipotrans = '$d->tipotrans' AND numero = $d->numero AND anulado = 0";
    $existe = (int)$db->getOneField($query) > 0;
    print json_encode(['existe' => ($existe ? 1 : 0)]);
});

$app->post('/sellofactura', function() {
    $d = json_decode(file_get_contents('php://input'));
    $db = new dbcpm();

    $query = "SELECT a.id, CONCAT('NC', '-', a.numero) AS tran, CONCAT(c.serie, '-', IFNULL(d.seriea, d.serieb)) AS reci 
    FROM tranban a INNER JOIN reclitran b ON b.idtranban = a.id INNER JOIN recibocli c ON b.idrecibocli = c.id INNER JOIN serierecli d ON d.idrecibocli = c.id 
    WHERE a.id = $d->idtranban";
    $sello = $db->getQuery($query)[0];
    return print json_encode($sello);
});

$app->post('/sellonc', function() {
    $d = json_decode(file_get_contents('php://input'));
    $db = new dbcpm();

    $query = "SELECT DISTINCT a.id, IFNULL(b.nombre, IFNULL(c.nombre, 'Clientes Varios')) AS cliente, f.concepto 
    FROM recibocli a INNER JOIN reclitran e ON e.idrecibocli = a.id LEFT JOIN cliente b ON a.idcliente = b.id 
    LEFT JOIN factura c ON a.nit = c.nit AND a.nit != 'CF' LEFT JOIN serierecli d ON d.idrecibocli = a.id INNER JOIN tranban f ON e.idtranban = f.id 
    WHERE e.idtranban = 0";
    $datos = $db->getQuery($query);


    if (count($datos) == 0) {
        $datos = $db->getQuery("SELECT DISTINCT a.id, a.beneficiario AS cliente, a.concepto FROM tranban a WHERE a.id = $d->idtranban");
    }

    return print json_encode($datos[0]);
});

$app->get('/montoots/:idot', function($idot){
    $db = new dbcpm();
    $query = "SELECT ROUND((ROUND(IF(c.eslocal = 1, IF(a.id = d.iddetpresupuesto, a.monto + SUM(d.monto), a.monto), 
    IF(a.id = d.iddetpresupuesto, (a.monto * a.tipocambio) + (d.monto * d.tipocambio), a.monto * a.tipocambio)) - (IFNULL((SELECT SUM(b.totfact) FROM detpresupuesto a INNER JOIN compra b ON a.id = b.ordentrabajo WHERE a.id = $idot AND a.idmoneda = b.idmoneda), 0.00) + 
    IFNULL(IF(c.eslocal = 1, (SELECT SUM(b.totfact * b.tipocambio) FROM detpresupuesto a INNER JOIN compra b ON a.id = b.ordentrabajo WHERE a.id = $idot AND a.idmoneda != b.idmoneda),
    (SELECT SUM(b.totfact) / b.tipocambio FROM detpresupuesto a INNER JOIN compra b ON a.id = b.ordentrabajo WHERE a.id = $idot AND a.idmoneda != b.idmoneda)), 0.00)), 2) +
    ROUND(IF(c.eslocal = 1, IF(a.id = d.iddetpresupuesto, a.monto + SUM(d.monto), a.monto), 
    IF(a.id = d.iddetpresupuesto, (a.monto * a.tipocambio) + (d.monto * d.tipocambio), a.monto * a.tipocambio)) - (IFNULL((SELECT SUM(b.totfact) FROM detpresupuesto a INNER JOIN compra b ON a.id = b.ordentrabajo WHERE a.id = $idot AND a.idmoneda = b.idmoneda), 0.00) + 
    IFNULL(IF(c.eslocal = 1, (SELECT SUM(b.totfact * b.tipocambio) FROM detpresupuesto a INNER JOIN compra b ON a.id = b.ordentrabajo WHERE a.id = $idot AND a.idmoneda != b.idmoneda),
    (SELECT SUM(b.totfact) / b.tipocambio FROM detpresupuesto a INNER JOIN compra b ON a.id = b.ordentrabajo WHERE a.id = $idot AND a.idmoneda != b.idmoneda)), 0.00)), 2) * 0.10), 2)
    AS monto
    FROM detpresupuesto a 
    INNER JOIN compra b ON a.id = b.ordentrabajo
    INNER JOIN moneda c ON c.id = a.idmoneda
    LEFT JOIN ampliapresupuesto d ON a.id = d.iddetpresupuesto
    WHERE a.id = $idot AND d.idestatuspresupuesto = 3";

    $monto = $db->getOneField($query);
    
    print json_encode(['monto' => $monto ? $monto : 0.00 ]);
});

$app->post('/calcisr', function(){
    $d = json_decode(file_get_contents('php://input'));
    $db = new dbcpm();
    
    $montoOriginal = (float)$d->montooriginal;
    $montoCalcISR = (float)$d->montocalcisr;
    $idbanco = $d->objBanco->id;

    $eslocal = (int)$db->getOneField("SELECT a.eslocal FROM moneda a INNER JOIN banco b ON a.id = b.idmoneda WHERE b.id = $idbanco") === 1;
    if (!$eslocal) {
        $montoCalcISR = round((float)$d->montocalcisr * (float)$d->tipocambio, 2);
    }

    $d->isr = $db->calculaISR($montoCalcISR);
    
    if (!$eslocal) {
        $d->isr = round($d->isr / (float)$d->tipocambio, 2);
    }

    $d->monto = round($montoOriginal - $d->isr, 2);

    print json_encode([
        'isr' => $d->isr,
        'monto' => $d->monto
    ]);
});

$app->post('/notaban', function () {
    $d = json_decode(file_get_contents('php://input'));
    $db = new dbcpm();
    $debe = array();
    $haber = array();

    // clase para fechas
    $letra = new stdClass();

    $letra->estampa = new DateTime();
    $letra->estampa = $letra->estampa->format('d-m-Y');

    $query = "SELECT 
            a.id,
            CONCAT('P', YEAR(a.fecha), LPAD(MONTH(a.fecha), 2, '0'), LPAD(DAY(a.fecha), 2, '0'), LPAD(1, 2, '0'), LPAD(a.id, 7, '0')) AS poliza,
            IF(a.tipotrans = 'C', 'CHEQUE', 
                IF(a.tipotrans = 'D', 'DEPÓSITO', 
                    IF(a.tipotrans = 'R', 'NOTA DE CRÉDITO BANCARIA', 
                        ' NOTA DE DÉBITO BANCARIA'))) AS nombre,
            c.nomempresa AS empresa,
            b.nombre AS banco,
            d.simbolo AS moneda,
            a.numero,
            DATE_FORMAT(a.fecha, '%d/%m/%Y') AS fecha,
            a.beneficiario,
            FORMAT(a.monto, 2) AS monto,
            a.concepto,
            a.tipocambio
        FROM
            tranban a
                INNER JOIN
            banco b ON a.idbanco = b.id
                INNER JOIN
            empresa c ON b.idempresa = c.id
                INNER JOIN
            moneda d ON b.idmoneda = d.id
        WHERE
            a.id = $d->idtran";
    $datos = $db->getQuery($query)[0];

    // datos usuario
    $datos->creado = isset($d->creado) ? $d->creado : 'N/E';

    $query = "SELECT 
                a.id,
                b.codigo,
                SUBSTR(b.nombrecta, 1, 60) AS cuenta,
                a.debe,
                a.haber
            FROM
                detallecontable a
                    INNER JOIN
                cuentac b ON a.idcuenta = b.id
            WHERE
                a.idorigen = $d->idtran AND a.origen = 1";
    $polizas = $db->getQuery($query);

    $cntsPolizas = count($polizas);

    for ($i = 0; $i < $cntsPolizas; $i++) {
        $poliza = $polizas[$i];
        array_push($debe, $poliza->debe);
        array_push($haber, $poliza->haber);
    }

    $total = new StdClass;

    $total->id = '';
    $total->codigo = '';
    $total->cuenta = 'Totales';
    $total->debe = round(array_sum($debe), 2);
    $total->haber = round(array_sum($haber), 2);
    array_push($polizas, $total);

    print json_encode(['fechas' => $letra, 'datos' => $datos, 'poliza' => $polizas]);
});

$app->get('/revexiste/:numero/:idbanco/:tipotrans', function($numero, $idbanco, $tipotrans) {
    $db = new dbcpm();
    $existe = $db->getOneField("SELECT id FROM tranban WHERE idbanco = $idbanco AND numero = $numero AND tipotrans = '$tipotrans'") > 0;
    print json_encode($existe);
});

$app->get('/revertir/:idtranban', function($idtranban) {
    $db = new dbcpm();
    $hoy = new DateTime();
    $hoy = $hoy->format('Y-m-d');

    $detcont = $db->getQuery("SELECT idcuenta, debe, haber FROM detallecontable WHERE origen = 1 AND idorigen = $idtranban AND anulado = 0");
    $doc = $db->getQuery("SELECT numero, monto, concepto, monto, idbanco, idempresa, fechaplanilla, id FROM tranban WHERE id = $idtranban")[0];

    $concpeto = 'REINGRESO ('.$doc->concepto.')';

    $db->doQuery("INSERT INTO tranban (idbanco, tipotrans, numero, esplanilla, fechaplanilla, fecha, monto, beneficiario, concepto, idempresa, iddocliquida) VALUES
    ($doc->idbanco, 'R', $doc->numero, 1, '$doc->fechaplanilla', '$hoy', $doc->monto, 'REINGRESO (PLANILLA EMPLEADOS)', '$concpeto', 
    $doc->idempresa, $idtranban)");
    $idnota = $db->getLastId();

    if ($idnota > 0) {
        foreach ($detcont as $det) {
            $db->doQuery("INSERT INTO detallecontable (origen, idorigen, idcuenta, debe, haber, conceptomayor, anulado) 
            VALUES (1, $idnota, $det->idcuenta, $det->haber, $det->debe, 'REINGRESO (".$doc->concepto.")', 0)");
        }
        $db->doQuery("UPDATE tranban SET liquidado = 1 WHERE id = $idtranban");
        print json_encode(['tipo' => 'success', 'mensaje' => 'Reversión exitosa']);
    } else {
        print json_encode(['tipo' => 'error', 'mensaje' => 'Error al revertir la transacción']);
    }
});

$app->post('/conectar_banco', function () use ($app) {
    $db = new dbcpm();

    $dest = new SFTPConnInfo('localhost', 222, 'aponce', 'y%YgW$Qk3x#a59Su', '/');
    $src = new SFTPConnInfo('190.242.184.121', 22, 'sftpSayet', 'S3Pd25S@y3t', '/');
    $conciliacion = new ConciliacionAutomatica($src, $dest);

    try {
        $archivos = $conciliacion->get_mt940(); 
        $conciliacion->read_mt940();
    } catch (Exception $e) {
        print json_encode(['tipo' => 'error', 'mensaje' => 'Error en la conexión, favor comunicarse con IT: ' . $e->getMessage()]);
        return;
    }

    if (count($archivos->errores)) {
        $error = $archivos->errores[0];
        $fecha = $archivos->fecha;
        $db->doQuery("INSERT INTO errores_ecuenta(descripcion, fecha) VALUES ('$error', '$fecha')");
        print json_encode(['tipo' => 'warning', 'mensaje' => 'Archivos extraídos con éxito, no se recibiron todos los archivos', 'errores' => $error]);
    }  else {
        print json_encode(['tipo' => 'success', 'mensaje' => 'Archivos extraídos con éxito']);
    }
    return;
});

$app->post('/conciliacion_automatica', function () {
    $db = new dbcpm();

    $query = "SELECT a.id, b.d_estado_cuenta AS id_real, a.monto FROM tranban a INNER JOIN d_estado_cuenta b ON a.numero = b.referencia AND b.monto = a.monto 
            INNER JOIN banco c ON a.idbanco = c.id INNER JOIN estado_cuenta d ON b.estado_cuenta = d.estado_cuenta WHERE b.tipo_transaccion = 'D' AND a.tipotrans = 'C' AND operado = 0 AND c.mt940 = d.cuenta
            AND (b.idtranban IS NULL OR b.d_estado_cuenta NOT IN (SELECT idecuenta FROM tranecuenta)) 
        UNION ALL 
            -- notas de debito
            SELECT a.id, b.d_estado_cuenta AS id_real, a.monto FROM tranban a INNER JOIN d_estado_cuenta b ON a.numban = b.referencia AND b.monto = a.monto 
            INNER JOIN banco c ON a.idbanco = c.id INNER JOIN estado_cuenta d ON b.estado_cuenta = d.estado_cuenta WHERE b.tipo_transaccion = 'D' AND a.tipotrans = 'B' AND operado = 0 AND c.mt940 = d.cuenta
            AND (b.idtranban IS NULL OR b.d_estado_cuenta NOT IN (SELECT idecuenta FROM tranecuenta)) 
        UNION ALL 
            -- notas de credito
            SELECT a.id, b.d_estado_cuenta AS id_real, a.monto FROM tranban a INNER JOIN d_estado_cuenta b ON (a.numban = b.referencia OR a.numero = b.referencia) AND b.monto = a.monto 
            INNER JOIN banco c ON a.idbanco = c.id INNER JOIN estado_cuenta d ON b.estado_cuenta = d.estado_cuenta WHERE b.tipo_transaccion = 'C' AND a.tipotrans = 'R' AND operado = 0 AND c.mt940 = d.cuenta
            AND (b.idtranban IS NULL OR b.d_estado_cuenta NOT IN (SELECT idecuenta FROM tranecuenta)) 
        UNION ALL 
            -- depositos 
            SELECT a.id, b.d_estado_cuenta AS id_real, a.monto FROM tranban a INNER JOIN d_estado_cuenta b ON a.numero = b.referencia AND b.monto = a.monto 
            INNER JOIN banco c ON a.idbanco = c.id INNER JOIN estado_cuenta d ON b.estado_cuenta = d.estado_cuenta WHERE b.tipo_transaccion = 'C' AND a.tipotrans = 'D' AND operado = 0 AND c.mt940 = d.cuenta
            AND (b.idtranban IS NULL OR b.d_estado_cuenta NOT IN (SELECT idecuenta FROM tranecuenta))";
    $match = $db->getQuery($query);

    $cuantos = count($match);
    if ($cuantos > 0) {
        foreach ($match as $key => $value) {
            $query = "INSERT INTO tranecuenta (idtranban, idecuenta, monto) VALUES ($value->id, $value->id_real, $value->monto)";
            $db->doQuery($query);
        }

        print json_encode(['tipo' => 'success', 'mensaje' => "Se han encontrado $cuantos documentos para conciliar."]);
    }
    return;
});

$app->post('/traer_documentos', function () {
    $db = new dbcpm();
    $d = json_decode(file_get_contents('php://input'));
    date_default_timezone_set("America/Guatemala");

    $letra = new stdClass();

    // para los select se estara usando el nombre idempresa y empresa para el idbanco y banco para que funcione la funcion constructora de reportes
    // ver 1 = todos los documentos emparejados; ver 2 = todos los documentos; ver 3 = documentos no emparejados automaticamente
    switch ($d->ver) {
        case 1:
            $query = "SELECT a.id, b.d_estado_cuenta AS id_real, c.id AS idempresa, a.tipotrans, a.numero AS numero_tran, b.referencia, a.monto AS debito, NULL AS credito, 
                        b.monto AS monto_real, c.idmoneda, DATE_FORMAT(a.fecha, '%d/%m/%Y') AS fecha, b.fecha AS concilia, a.beneficiario, 
                        NULL AS numban, 1 AS idtipotrans, CONCAT(c.siglas, '-', c.nocuenta) AS empresa, c.siglas, a.concepto, NULL AS numero, NULL AS abreviatura, e.simbolo AS moneda
                        FROM tranban a INNER JOIN d_estado_cuenta b ON a.numero = b.referencia AND b.monto = a.monto INNER JOIN banco c ON a.idbanco = c.id 
                        INNER JOIN estado_cuenta d ON b.estado_cuenta = d.estado_cuenta INNER JOIN moneda e ON c.idmoneda = e.id
                        WHERE b.tipo_transaccion = 'D' AND a.tipotrans = 'C' AND operado = 0 AND c.idempresa = $d->idempresa ";
            $query.= isset($d->delstr) && isset($d->alstr) ? "AND b.fecha BETWEEN '$d->delstr' AND '$d->alstr'" : "";
            $query.= "AND c.mt940 = d.cuenta UNION ALL 
                        -- notas de debito
                    SELECT a.id, b.d_estado_cuenta AS id_real, c.id AS idempresa, a.tipotrans, a.numero AS numero_tran, b.referencia, a.monto AS debito, NULL AS credito, 
                        b.monto AS monto_real, c.idmoneda, DATE_FORMAT(a.fecha, '%d/%m/%Y') AS fecha, b.fecha AS concilia, a.beneficiario, a.numban, 
                        4 AS idtipotrans, CONCAT(c.siglas, '-', c.nocuenta) AS empresa, c.siglas, a.concepto, NULL AS numero, NULL AS abreviatura, e.simbolo AS moneda
                        FROM tranban a INNER JOIN d_estado_cuenta b ON a.numban = b.referencia AND b.monto = a.monto INNER JOIN banco c ON a.idbanco = c.id 
                        INNER JOIN estado_cuenta d ON b.estado_cuenta = d.estado_cuenta INNER JOIN moneda e ON c.idmoneda = e.id
                        WHERE b.tipo_transaccion = 'D' AND a.tipotrans = 'B' AND operado = 0 AND c.idempresa = $d->idempresa ";
            $query.= isset($d->delstr) && isset($d->alstr) ? "AND b.fecha BETWEEN '$d->delstr' AND '$d->alstr'" : "";
            $query.="AND c.mt940 = d.cuenta UNION ALL 
                        -- notas de credito
                    SELECT a.id, b.d_estado_cuenta AS id_real, c.id AS idempresa, a.tipotrans, a.numero AS numero_tran, b.referencia, NULL AS debito, a.monto AS credito, 
                        b.monto AS monto_real, c.idmoneda, DATE_FORMAT(a.fecha, '%d/%m/%Y') AS fecha, b.fecha AS concilia, a.beneficiario, a.numban, 
                        3 AS idtipotrans, CONCAT(c.siglas, '-', c.nocuenta) AS empresa, c.siglas, a.concepto, NULL AS numero, NULL AS abreviatura, e.simbolo AS moneda
                        FROM tranban a INNER JOIN d_estado_cuenta b ON a.numban = b.referencia AND b.monto = a.monto INNER JOIN banco c ON a.idbanco = c.id 
                        INNER JOIN estado_cuenta d ON b.estado_cuenta = d.estado_cuenta INNER JOIN moneda e ON c.idmoneda = e.id
                        WHERE b.tipo_transaccion = 'C' AND a.tipotrans = 'R' AND operado = 0 AND c.idempresa = $d->idempresa "; 
            $query.= isset($d->delstr) && isset($d->alstr) ? "AND b.fecha BETWEEN '$d->delstr' AND '$d->alstr'" : "";
            $query.="AND c.mt940 = d.cuenta UNION ALL 
                        -- depositos 
                    SELECT a.id, b.d_estado_cuenta AS id_real, c.id AS idempresa, a.tipotrans, a.numero AS numero_tran, b.referencia, NULL AS debito, a.monto AS credito, 
                        b.monto AS monto_real, c.idmoneda, DATE_FORMAT(a.fecha, '%d/%m/%Y') AS fecha,  b.fecha AS concilia, a.beneficiario, 
                        NULL AS numban, 2 AS idtipotrans, CONCAT(c.siglas, '-', c.nocuenta) AS empresa, c.siglas, a.concepto, NULL AS numero, NULL AS abreviatura, e.simbolo AS moneda
                        FROM tranban a INNER JOIN d_estado_cuenta b ON a.numero = b.referencia AND b.monto = a.monto INNER JOIN banco c ON a.idbanco = c.id 
                        INNER JOIN estado_cuenta d ON b.estado_cuenta = d.estado_cuenta INNER JOIN moneda e ON c.idmoneda = e.id
                        WHERE b.tipo_transaccion = 'C' AND a.tipotrans = 'D' AND operado = 0 AND c.idempresa = $d->idempresa ";
            $query.= isset($d->delstr) && isset($d->alstr) ? "AND b.fecha BETWEEN '$d->delstr' AND '$d->alstr'" : "";  
            $query.="AND c.mt940 = d.cuenta ORDER BY 3, 12, 4, 5";
            break;
        case 2:
            $query = "SELECT a.d_estado_cuenta AS id, c.id AS idempresa, a.fecha AS concilia, 
                        IF(a.tipo_transaccion = 'C', '(C) Créditos', '(D) Débitos') AS tipotrans, a.referencia AS numero_tran, a.descripcion AS beneficiario, 
                        IF(a.tipo_transaccion = 'D', a.monto, NULL) AS debito, IF(a.tipo_transaccion = 'C', a.monto, NULL) AS credito, a.monto, NULL AS numero, 
                        NULL AS abreviatura, IF(a.tipo_transaccion = 'C', 1, 2) AS idtipotrans, CONCAT(c.siglas, '-', c.nocuenta) AS empresa, c.siglas, d.simbolo AS moneda 
                        FROM d_estado_cuenta a INNER JOIN estado_cuenta b ON a.estado_cuenta = b.estado_cuenta INNER JOIN banco c ON c.mt940 = b.cuenta 
                        INNER JOIN moneda d ON c.idmoneda = d.id
                        WHERE b.estado_cuenta NOT IN(1, 2, 3, 4) AND c.idempresa = $d->idempresa ";
            $query.= isset($d->delstr) && isset($d->alstr) ? "AND a.fecha BETWEEN '$d->delstr' AND '$d->alstr'" : ""; 
            $query.="AND a.idtranban IS NULL ORDER BY 2, 3, 4, 5";
            break;
        case 3: 
            $query = "SELECT a.d_estado_cuenta AS id, c.id AS idempresa, a.fecha AS concilia, e.abreviatura AS nomempresa, 
                        IF(a.tipo_transaccion = 'C' OR a.descripcion LIKE '%NOTA DE CREDITO%', '(C) Créditos', '(D) Débitos') AS tipotrans, a.referencia AS numero_tran, a.descripcion AS beneficiario, 
                        IF(a.tipo_transaccion = 'D', a.monto, NULL) AS debito, IF(a.tipo_transaccion = 'C' OR a.descripcion LIKE '%NOTA DE CREDITO%', a.monto, NULL) AS credito, a.monto, b.saldo_inicial AS abreviatura, 
                        b.saldo_final AS numero, IF(a.tipo_transaccion = 'C' OR a.descripcion LIKE '%NOTA DE CREDITO%', 1, 2) AS idtipotrans, CONCAT(c.siglas, '-', c.nocuenta) AS empresa, c.siglas, d.simbolo AS moneda, a.impreso
                        FROM d_estado_cuenta a INNER JOIN estado_cuenta b ON a.estado_cuenta = b.estado_cuenta INNER JOIN banco c ON c.mt940 = b.cuenta
                        INNER JOIN moneda d ON c.idmoneda = d.id INNER JOIN empresa e ON c.idempresa = e.id
                        WHERE b.estado_cuenta NOT IN(1, 2, 3, 4) ";
            $query.= isset($d->idempresa) ? "AND c.idempresa = $d->idempresa " : "";
            $query.= isset($d->delstr) && isset($d->alstr) ? "AND a.fecha BETWEEN '$d->delstr' AND '$d->alstr'" : "";  
            $query.="ORDER BY 2, 3, 4, 5 , 6";
            break;
    }
    $datos = $db->getQuery($query);

    if ($d->reporte) {
        $reporte = new GeneradorReportes($datos, 'transacciones', [], false);
        $datos = $reporte->getReporte();

        $letra->estampa = new DateTime();
        $letra->estampa = $letra->estampa->format('d-m-Y H:i');
        $letra->del = new DateTime($d->del);
        $letra->del = $letra->del->format('d/m/Y');
        $letra->al = new DateTime($d->al);
        $letra->al = $letra->al->format('d/m/Y');
        $letra->titulo = $d->ver == 1 ? 'Reporte Conciliados' : ($d->ver == 2 ? 'Reporte sin conciliar' : 'Estado de cuenta');
        $letra->usuario = isset($d->idusuario) ? $db->getOneField("SELECT iniciales FROM usuario WHERE id = $d->idusuario") : 'N.E';
        $letra->tipo = $d->ver == 1 ? true : null;
    }

    print json_encode([ 'encabezado' => $letra, 'bancos' => $datos ]);
});

$app->post('/ca', function () {
    $db = new dbcpm();
    $d = json_decode(file_get_contents('php://input'));

    foreach ($d as $tran) {
        $query = "UPDATE tranban SET operado = 1, fechaoperado = '$tran->concilia' WHERE id = $tran->id";
        $db->doQuery($query);
    }
});

$app->get('/lstposibledocs/:idbanco/:numero/:monto/:tipo', function ($idbanco, $numero, $monto, $tipo) {
    $db = new dbcpm();
    $query = "SELECT a.fecha, a.id, a.numero, a.monto, a.tipotrans, b.nomcuenta AS banco, a.beneficiario, a.concepto, c.simbolo AS moneda, a.tipotrans AS tipo FROM tranban a INNER JOIN banco b ON a.idbanco = b.id INNER JOIN moneda c ON b.idmoneda = c.id WHERE a.idbanco = $idbanco AND (a.numero = '$numero' OR a.numban = '$numero')";
    $datos = $db->getQuery($query);
    print json_encode($datos);
});

$app->post('/prntnotas', function () {
    $d = json_decode(file_get_contents('php://input'));
    $db = new dbcpm();
    date_default_timezone_set("America/Guatemala");

    $db->doQuery("UPDATE d_estado_cuenta SET impreso = 1 WHERE d_estado_cuenta = $d->idnota");

    $query = "SELECT 
                a.d_estado_cuenta AS id,
                a.referencia AS numero,
                CONCAT('Nota de ',
                        IF(tipo_transaccion = 'C',
                            'Crédito',
                            'Débito')) AS concepto,
                DATE_FORMAT(a.fecha, '%d/%m/%Y') AS fecha,
                'Monetaria' AS tipo_cuenta,
                a.descripcion,
                IF(tipo_transaccion = 'C',
                    'CRÉDITO POR',
                    'DÉBITO POR') AS razon,
                c.nomcuenta AS nombre,
                c.nocuenta,
                CONCAT(d.codgface, d.simbolo) AS moneda,
                a.monto,
                e.logo 
            FROM
                d_estado_cuenta a
                    INNER JOIN
                estado_cuenta b ON a.estado_cuenta = b.estado_cuenta
                    INNER JOIN
                banco c ON c.mt940 = b.cuenta
                    INNER JOIN
                moneda d ON c.idmoneda = d.id
                    LEFT JOIN 
                bancopais e ON c.idbancopais = e.id
            WHERE
                a.d_estado_cuenta = $d->idnota";
    $datos = $db->getQuery($query)[0];


    $fecha = new DateTime();
    $datos->estampa = $fecha->format('d-m-Y H:i');
    $datos->usuario = isset($d->iniciales) ? $d->iniciales : 'N/E';

    print json_encode([ 'nota' => $datos ]);
});

$app->get('/tran_recibos/:idempresa', function ($idempresa) {
    $db = new dbcpm();

    $query = "SELECT d_estado_cuenta AS id, c.id AS idbanco, d.id AS idmoneda, referencia AS numero, a.monto, d.simbolo AS moneda, FORMAT(a.monto, 2) AS monto_str, SUBSTRING(c.siglas, 4, 6) AS banco, DATE_FORMAT(a.fecha, '%d/%m/%Y') AS fecha, a.descripcion AS concepto, e.abreviatura AS empresa, c.idbancopais AS bancopais
    FROM d_estado_cuenta a INNER JOIN estado_cuenta b ON a.estado_cuenta = b.estado_cuenta INNER JOIN banco c ON c.mt940 = b.cuenta INNER JOIN moneda d ON c.idmoneda = d.id INNER JOIN empresa e ON c.idempresa = e.id
    WHERE tipo_transaccion = 'C' AND (a.idtranban IS NULL OR a.idtranban = 0) AND b.estado_cuenta NOT IN(1, 2, 3, 4) AND a.impreso = 1 AND c.idempresa = $idempresa";
    $trans = $db->getQuery($query);

    print json_encode($trans);
});

// creacion de nota de credito por medio de recibo de clientes
$app->post('/cc', function () {
    $db = new dbcpm();
    $d = json_decode(file_get_contents('php://input'));
    $success = false;

    $idtran = $db->getQuery("SELECT d_estado_cuenta FROM detpagorecli WHERE idreccli = $d->idrecibocli AND d_estado_cuenta > 0");

    if (count($idtran) > 0) {
        foreach ($idtran as $tran) {
            $generar = $db->getOneField("SELECT idtranban FROM d_estado_cuenta WHERE d_estado_cuenta = $tran->d_estado_cuenta AND idtranban > 0") > 0;
            if (!$generar) {
                $query = "SELECT a.d_estado_cuenta AS id, c.id AS idbanco, TRIM(LEADING '0' FROM a.referencia) AS numero, DATE_FORMAT(NOW(), '%Y-%m-%d') AS fecha, a.monto, 6 AS usuario, a.fecha AS operado, c.idempresa, c.idmoneda
                FROM d_estado_cuenta a INNER JOIN estado_cuenta b ON a.estado_cuenta = b.estado_cuenta INNER JOIN banco c ON c.mt940 = b.cuenta WHERE a.d_estado_cuenta = $tran->d_estado_cuenta";
                $tran = $db->getQuery($query)[0];

                $tran->fecha = $db->getOneField("SELECT fecha FROM recibocli WHERE id = $d->idrecibocli");

                $query = "SELECT a.id, IFNULL(e.nombre, c.nombre) AS beneficiario, CONCAT('Ingreso recibo clientes ', a.serie, '-', 
                IFNULL(d.seriea, d.serieb), '[', a.concepto, ']', 'Facturas: ', GROUP_CONCAT(c.serie, '-', c.numero)) AS concepto 
                FROM recibocli a INNER JOIN detcobroventa b ON b.idrecibocli = a.id INNER JOIN factura c ON b.idfactura = c.id INNER JOIN serierecli d ON d.idrecibocli = a.id 
                LEFT JOIN cliente e ON a.idcliente = e.id WHERE a.id = $d->idrecibocli GROUP BY a.id";
                $recibo = $db->getQuery($query)[0];

                $existe = $db->getOneField("SELECT id FROM tranban WHERE numero = $tran->numero AND idbanco = $tran->idbanco AND tipotrans = 'R'");

                if ($existe > 0) {
                    $numban = $tran->numero;
                    do {
                        $tran->numero++;
                        $existe = $db->getOneField("SELECT id FROM tranban WHERE numero = $tran->numero AND idbanco = $tran->idbanco AND tipotrans = 'R'");
                    } while ($existe > 0);
                } else {
                    $numban = 0;
                }

                $tc = 1;

                if ($tran->idmoneda == 2) {
                    $tc = $db->getOneField("SELECT tipocambio FROM tipocambio WHERE fecha = '$tran->operado'");
                    $tc = $tc > 1 ? $tc : $db->getOneField("SELECT tipocambio FROM tipocambio WHERE fecha = '$tran->fecha'");
                }

                $query = "INSERT INTO tranban (idbanco, tipotrans, numero, fecha, monto, beneficiario, concepto, operado, fechaoperado, anticipo, idbeneficiario, origenbene, tipocambio, numban, idusuario, pendiente) 
                        VALUES ($tran->idbanco, 'R', $tran->numero, '$tran->fecha', $tran->monto, '$recibo->beneficiario', '$recibo->concepto', 1, '$tran->operado', 0, 0, 0, $tc, $numban, $tran->usuario, 1)";
                $db->doQuery($query);
                $lastid = $db->getLastId();
                if ($lastid > 0) {
                    $cuenta_cliente = $db->getOneField("SELECT c.id FROM recibocli a INNER JOIN contrato b ON a.idcliente = b.idcliente AND b.inactivo = 0 AND b.idempresa = $tran->idempresa 
                    INNER JOIN cuentac c ON b.idcuentac = c.codigo AND c.idempresa = $tran->idempresa WHERE a.id = $recibo->id");
                    $cuenta_cliente = isset($cuenta_cliente) ? $cuenta_cliente : $db->getOneFiled("SELECT idcuentac FROM detcontempresa WHERE idempresa = $tran->idempresa AND idtipoconfig = 30");

                    $query = "INSERT INTO detallecontable(origen, idorigen, idcuenta, debe, haber, conceptomayor) 
                            VALUES(1, $lastid, $cuenta_cliente, 0.00, $tran->monto * $tc, '$recibo->concepto')";
                    $db->doQuery($query);

                    $ctabco = (int)$db->getOneField("SELECT idcuentac FROM banco WHERE id = $tran->idbanco");
                    if($ctabco > 0){
                        $query = "INSERT INTO detallecontable(origen, idorigen, idcuenta, debe, haber, conceptomayor) VALUES(
                        1, $lastid, $ctabco, $tran->monto * $tc, 0.00, '$recibo->concepto')";
                        $db->doQuery($query);
                    };

                    $success = true;

                    $db->doQuery("INSERT INTO reclitran (idrecibocli, idtranban, monto) VALUES ($recibo->id, $lastid, $tran->monto)");
                    $db->doQuery("UPDATE d_estado_cuenta SET idtranban = $lastid WHERE d_estado_cuenta = $tran->id");
                }
            }
        }
    }
    return json_encode(['success' => $success]);
});

$app->post('/apr', function () {
    $d = json_decode(file_get_contents('php://input'));
    $db = new dbcpm();

    $update = "UPDATE tranban SET pendiente = 0 WHERE id = $d->id";
    $db->doQuery($update);

    $success = $db->getOneField("SELECT pendiente FROM tranban WHERE id = $d->id") == 0;

    return json_encode(['success' => $success]);
});

function compararPorId($a, $b) {
    return $a->id <=> $b->id;
}

$app->post('/tran_pendientes', function () {
    $d = json_decode(file_get_contents('php://input'));
    $db = new dbcpm();

    $query = "SELECT 
            a.id,
            DATE_FORMAT(a.fecha, '%d/%m/%Y') AS fecha,
            d.iniciales AS usuario,
            a.tipotrans,
            IF(a.numban = 0 OR a.numban IS NULL, a.numero, a.numban) AS transaccion,
            c.simbolo AS moneda,
            a.monto,
            f.documento AS factura,
            g.nombre AS proveedor,
            h.nomproyecto AS proyecto, 
            f.idproveedor,
            g.concepto,
            h.id AS idproyecto,
            f.idempresa,
            f.idunidad
        FROM
            tranban a
                INNER JOIN
            banco b ON a.idbanco = b.id
                INNER JOIN
            moneda c ON b.idmoneda = c.id
                INNER JOIN
            usuario d ON a.idusuario = d.id
                INNER JOIN
            detpagocompra e ON e.idtranban = a.id
                INNER JOIN
            compra f ON e.idcompra = f.id
                INNER JOIN
            proveedor g ON f.idproveedor = g.id
                INNER JOIN 
            proyecto h ON f.idproyecto = h.id
        WHERE
            (f.idreembolso IS NULL
                OR f.idreembolso = 0)
                AND (f.ordentrabajo IS NULL
                OR f.ordentrabajo = 0) 
                AND (a.fecha BETWEEN '$d->fdelstr' AND '$d->falstr') 
                AND g.hoja_control = 1 ";
    $query.= isset($d->idempresa) ? "AND f.idempresa = $d->idempresa " : "";
    $query.= isset($d->idproyecto) ? "AND f.idproyecto = $d->idproyecto " : "";
    $query.= isset($d->idproveedor) ? "AND f.idproveedor = $d->idproveedor " : "";
    $query.= $d->revisando ? "AND a.revisado = 0 GROUP BY a.id" : "AND a.revisado > 0 AND a.autorizado = 0 GROUP BY a.id";
    $data = $db->getQuery($query);

    $cnt = count($data);
    for ($i = 0; $i < $cnt; $i++) {
        $tran = $data[$i];

        $query = "SELECT 
                    c.id,
                    DATE_FORMAT(c.fecha, '%d/%m/%Y') AS fecha,
                    CONCAT(c.tipotrans, '-', c.numero) AS tran,
                    a.documento AS factura,
                    c.monto,
                    a.conceptomayor
                FROM
                    compra a
                        INNER JOIN
                    detpagocompra b ON b.idcompra = a.id
                        INNER JOIN
                    tranban c ON b.idtranban = c.id
                WHERE
                    a.idproveedor = $tran->idproveedor
                        AND a.idproyecto = $tran->idproyecto
                        AND (a.idreembolso = 0
                        OR a.idreembolso IS NULL)
                        AND (a.ordentrabajo IS NULL
                        OR a.ordentrabajo = 0)
                        AND a.idempresa = $tran->idempresa ";
        $query.= $tran->idunidad > 0 ? "AND a.idunidad = $tran->idunidad " : "";
        $query.="ORDER BY c.fecha DESC
                LIMIT 5 ";
        $hist = $db->getQuery($query);

        $sum = 0.0;
        foreach ($hist as $h) {
            $sum += (float)$h->monto;
        }
        $promedio = count($hist) > 0 ? round($sum / count($hist), 2) : 0.00;

        $tran->historial = $hist;
        $tran->promedio = $promedio;
        $data[$i] = $tran;
    }

    print json_encode($data);
});

$app->post('/revtran', function () {
    $d = json_decode(file_get_contents('php://input'));
    $db = new dbcpm();
    foreach ($d AS $tran) {
        $update = "UPDATE tranban SET revisado = $tran->idusuario, fecha_revisado = '$tran->fecha' WHERE id = $tran->id";
        $db->doQuery($update);

        $success = $db->getOneField("SELECT revisado FROM tranban WHERE id = $tran->id") == 1;
    }

    return json_encode(['success' => $success]);
}); 

$app->post('/auttran', function () {
    $d = json_decode(file_get_contents('php://input'));
    $db = new dbcpm();

    foreach ($d AS $tran) {
        $update = "UPDATE tranban SET autorizado = $tran->idusuario, fecha_autorizado = '$tran->fecha' WHERE id = $tran->id";
        $db->doQuery($update);
    }

    $success = $db->getOneField("SELECT autorizado FROM tranban WHERE id = $tran->id") == 1;

    return json_encode(['success' => $success]);
});

$app->get('/errores_mt940', function () {
    $db = new dbcpm();

    $query = "SELECT id, descripcion, fecha, revisado FROM errores_ecuenta WHERE revisado = 0";
    $errores = $db->getQuery($query);

    return print json_encode($errores);
});

$app->post('/rerr', function () {
    $d = json_decode(file_get_contents('php://input'));
    $db = new dbcpm();

    $db->doQuery("UPDATE errores_ecuenta SET revisado = 1 WHERE id = $d->id");

    $success = $db->getOneField("SELECT revisado FROM errores_ecuenta WHERE id = $d->id") == 1;

    return print json_encode($success);
});

$app->get('/emparejar_debitos/:del/:al/:idempresa', function ($del, $al, $idempresa) {
    $db = new dbcpm();

    $query = "SELECT a.id, CONCAT(b.siglas, ' (', b.nocuenta, ')') AS banco, a.numero, a.monto, a.fecha,
                SUBSTRING(a.concepto, 1, 50) AS concepto, c.referencia AS numban,
                c.monto AS montoban, c.fecha AS fechaban, c.descripcion, e.simbolo AS moneda,
                c.d_estado_cuenta AS id_banco, 1 AS tipo,
                CONCAT(e.simbolo, '.', FORMAT(c.monto, 2)) AS montobanstr,
                DATE_FORMAT(c.fecha, '%d/%m/%Y') AS fechabanstr,
                a.operado AS emparejado, a.idbanco, a.tipotrans
            FROM tranban a
            INNER JOIN banco b ON a.idbanco = b.id
            LEFT JOIN d_estado_cuenta c ON (a.numban = c.referencia OR a.numero = c.referencia)
            LEFT JOIN estado_cuenta d ON d.estado_cuenta = c.estado_cuenta
            INNER JOIN moneda e ON b.idmoneda = e.id
            WHERE a.fecha >= '$del' AND a.fecha <= '$al'
            AND b.mt940 IS NOT NULL
            AND a.tipotrans IN ('C','B')
            AND b.mt940 = d.cuenta
            AND b.idempresa = $idempresa 
            UNION ALL
            SELECT a.id, CONCAT(b.siglas, ' (', b.nocuenta, ')') AS banco, a.numero, a.monto, a.fecha,
                SUBSTRING(a.concepto, 1, 50) AS concepto, c.referencia AS numban,
                c.monto AS montoban, c.fecha AS fechaban, c.descripcion, e.simbolo AS moneda,
                c.d_estado_cuenta AS id_banco, 2 AS tipo,
                CONCAT(e.simbolo, '.', FORMAT(c.monto, 2)) AS montobanstr,
                DATE_FORMAT(c.fecha, '%d/%m/%Y') AS fechabanstr,
                a.operado AS emparejado, a.idbanco, a.tipotrans
            FROM tranban a
            INNER JOIN banco b ON a.idbanco = b.id
            LEFT JOIN d_estado_cuenta c ON a.fecha = c.fecha AND a.monto = c.monto
            LEFT JOIN estado_cuenta d ON d.estado_cuenta = c.estado_cuenta
            INNER JOIN moneda e ON b.idmoneda = e.id
            WHERE a.fecha >= '$del' AND a.fecha <= '$al'
            AND b.mt940 IS NOT NULL
            AND a.tipotrans IN ('B', 'C')
            AND b.mt940 = d.cuenta
            AND (a.numban != c.referencia AND a.numero != c.referencia)
            AND b.idempresa = $idempresa
            UNION ALL
            SELECT a.id, CONCAT(b.siglas, ' (', b.nocuenta, ')') AS banco, a.numero, a.monto, a.fecha,
                SUBSTRING(a.concepto, 1, 50) AS concepto, c.referencia AS numban,
                c.monto AS montoban, c.fecha AS fechaban, c.descripcion, e.simbolo AS moneda,
                c.d_estado_cuenta AS id_banco, 3 AS tipo,
                CONCAT(e.simbolo, '.', FORMAT(c.monto, 2)) AS montobanstr,
                DATE_FORMAT(c.fecha, '%d/%m/%Y') AS fechabanstr,
                a.operado AS emparejado, a.idbanco, a.tipotrans
            FROM tranban a
            INNER JOIN banco b ON a.idbanco = b.id
            LEFT JOIN d_estado_cuenta c ON a.monto = c.monto AND a.fecha != c.fecha
            LEFT JOIN estado_cuenta d ON d.estado_cuenta = c.estado_cuenta 
            INNER JOIN moneda e ON b.idmoneda = e.id
            LEFT JOIN tranecuenta f ON c.d_estado_cuenta = f.idecuenta
            WHERE a.fecha >= '$del' AND a.fecha <= '$al'
            AND b.mt940 IS NOT NULL
            AND a.tipotrans IN ('C','B')
            AND b.mt940 = d.cuenta
            AND ((c.idtranban IS NULL OR c.idtranban = 0) OR ((c.monto - f.monto) > 0))
            AND b.idempresa = $idempresa 
            AND a.id NOT IN (
                SELECT a.id
                    FROM tranban a
                    INNER JOIN banco b ON a.idbanco = b.id
                    LEFT JOIN d_estado_cuenta c ON (a.numban = c.referencia OR a.numero = c.referencia)
                    LEFT JOIN estado_cuenta d ON d.estado_cuenta = c.estado_cuenta
                    INNER JOIN moneda e ON b.idmoneda = e.id
                    WHERE a.fecha >= '$del' AND a.fecha <= '$al'
                    AND b.mt940 IS NOT NULL
                    AND a.tipotrans IN ('C','B')
                    AND b.mt940 = d.cuenta
                    AND b.idempresa = $idempresa 
                UNION
                SELECT a.id
                FROM tranban a
                INNER JOIN banco b ON a.idbanco = b.id
                LEFT JOIN d_estado_cuenta c ON a.fecha = c.fecha AND a.monto = c.monto
                LEFT JOIN estado_cuenta d ON d.estado_cuenta = c.estado_cuenta
                WHERE a.fecha >= '$del' AND a.fecha <= '$al'
                    AND b.mt940 IS NOT NULL
                    AND a.tipotrans IN ('B', 'C')
                    AND b.mt940 = d.cuenta
                    AND a.numban != c.referencia
                    AND b.idempresa = $idempresa
            )
            -- los que no tienen documento bancario aun
            -- UNION  
            -- SELECT a.id, CONCAT(b.siglas, ' (', b.nocuenta, ')') AS banco, a.numero, a.monto, a.fecha, SUBSTRING(a.concepto, 1, 50) AS concepto, NULL AS numban, 
            -- NULL AS montoban, NULL AS fechaban, NULL AS descripcion, e.simbolo AS moneda,NULL AS id_banco, 4 AS tipo, NULL AS montobanstr, NULL AS fechabanstr, 
            -- 1 AS emparejado, a.idbanco, a.tipotrans FROM tranban a INNER JOIN banco b ON a.idbanco = b.id INNER JOIN moneda e ON b.idmoneda = e.id 
            -- WHERE a.fecha >= '$del' AND a.fecha <= '$al' AND b.mt940 IS NOT NULL AND a.tipotrans IN ('C','B') AND a.operado = 0 
            -- AND (a.numban = 0 or a.numban is null) AND b.idempresa = $idempresa AND a.monto NOT IN(SELECT a.monto FROM d_estado_cuenta a 
            -- INNER JOIN estado_cuenta b ON a.estado_cuenta = b.estado_cuenta INNER JOIN banco c ON b.cuenta = c.mt940 WHERE c.idempresa = $idempresa 
            -- AND (a.idtranban IS NULL OR a.idtranban = 0))
            ORDER BY 1";
    $debitos = $db->getQuery($query);

    $grouped = [];
    foreach ($debitos as $row) {
        if (is_object($row) && isset($row->id)) {
            if (!isset($grouped[$row->id])) {
                $grouped[$row->id] = [
                    'id' => $row->id,
                    'matches' => []
                ];
            }
            $grouped[$row->id]['matches'][] = $row;
        }
    }

    // Reindexamos para que sea array numérico
    $result = array_values($grouped);

    return print json_encode($result);
});

$app->post('/auto_emparejar', function () {
    $db = new dbcpm();
    $d = json_decode(file_get_contents('php://input'));

    if (count($d) > 0) {
        foreach ($d as $item) {
            $idtranban = $item->id;
            $idbanco = $item->id_banco;

            $query = "SELECT operado, numban, tipotrans FROM tranban WHERE id = $idtranban";
            $operada = $db->getQuery($query)[0];

            if ($operada->tipotrans == 'B') {
                $db->doQuery("UPDATE tranban SET operado = 1, fechaoperado = '$item->fechaban', numban = $item->numban WHERE id = $idtranban");
            } else {
                $db->doQuery("UPDATE tranban SET operado = 1, fechaoperado = '$item->fechaban' WHERE id = $idtranban");
            }

            $query = "INSERT INTO tranecuenta (idtranban, idecuenta, monto) VALUES ($idtranban, $idbanco, $item->monto)";
            $db->doQuery($query);

            // $db->doQuery("UPDATE d_estado_cuenta SET idtranaban = $idtranban WHERE d_estado_cuenta = $idbanco");
        }

        print json_encode(['tipo' => 'success', 'mensaje' => "Se han emparejado los documentos seleccionados."]);
    }
});

$app->get('/token_gyt', function () {
    date_default_timezone_set("America/Guatemala");
    $db = new dbcpm();
    $estatus = new stdClass();

    // pSemilla YYYYMMDD 
    $semilla    = date("Ymd"); 

    // traer datos del usuario
    $query = "SELECT usuario, clave, llave FROM usuario_banco WHERE id = 1";
    $usuario = $db->getQuery($query)[0];

    // Derivar la llave AES-256 con PBKDF2 (SHA1, 2 iteraciones, 32 bytes)
    $aesKey = hash_pbkdf2("sha1", $usuario->usuario, $semilla, 2, 32, true);

    // Cifrar con AES-256-CBC
    $encrypted = openssl_encrypt($usuario->clave, "AES-256-CBC", $aesKey, OPENSSL_RAW_DATA, $usuario->llave);

    // Convertir a Base64
    $claveFinal = base64_encode($encrypted);

    // Construir XML SOAP con el namespace correcto
    $xml = '<?xml version="1.0" encoding="UTF-8"?>
    <s:Envelope xmlns:s="http://schemas.xmlsoap.org/soap/envelope/">
        <s:Body>
            <AutenticarUsuario xmlns="http://tempuri.org/">
                <usuario>'.$usuario->usuario.'</usuario>
                <clave>'.$claveFinal.'</clave>
                <producto>01</producto>
            </AutenticarUsuario>
        </s:Body>
    </s:Envelope>';

    // Endpoint real
    $url = "https://ws.ss.gytcontinental.com.gt/WsBancaMTS/WsMTS.svc";

    // Headers SOAP CORRECTOS
    $headers = [
        "Content-Type: text/xml; charset=utf-8",
        "SOAPAction: \"http://tempuri.org/IService1/AutenticarUsuario\"",
        "Content-Length: " . strlen($xml)
    ];

    // Enviar request
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $xml);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

    $response = curl_exec($ch);

    if (curl_errno($ch)) {
        echo "Error CURL: " . curl_error($ch);
    }

    curl_close($ch);

    // Procesar la respuesta XML
    $xml = simplexml_load_string($response);

    // Registrar namespace del envelope
    $xml->registerXPathNamespace('s', 'http://schemas.xmlsoap.org/soap/envelope/');
    $xml->registerXPathNamespace('t', 'http://tempuri.org/');

    // Buscar el nodo <respuesta>
    $respuestaNodes = $xml->xpath('//t:AutenticarUsuarioResponse/t:AutenticarUsuarioResult/respuesta');

    if ($respuestaNodes && isset($respuestaNodes[0])) {
        $respuesta = $respuestaNodes[0];
        if ((int)$respuesta->codigo === 0) {
            $estatus->tipo = 'success';
            $estatus->exito = true;
            $estatus->mensaje = 'Token obtenido correctamente.';
            $estatus->token = (string)$respuesta->token;
        } else {
            $estatus->tipo = 'error';
            $estatus->exito = false;
            $estatus->mensaje = 'Error al obtener token: ' . (string)$respuesta->codigo;
        }
        print json_encode($estatus);
    } else {
        echo json_encode([
            'tipo' => 'error',
            'exito' => false,
            'mensaje' => 'No se encontró nodo <respuesta> en el XML'
        ]);
    }
});

$app->post('/generar_gyt', function () {
    $db = new dbcpm();
    $d = json_decode(file_get_contents('php://input'));

    $usuario = $db->getOneField("SELECT usuario FROM usuario_banco WHERE id = 1");
    $cuenta = '0' . $db->getOneField("SELECT mt940 FROM banco WHERE id = $d->idcuenta");
    $tipo    = "940";                 // MT940

    /// Paso 1: GenerarEstadoCtaFecha
    $xmlGenerar = '<?xml version="1.0" encoding="UTF-8"?>
    <s:Envelope xmlns:s="http://schemas.xmlsoap.org/soap/envelope/">
        <s:Body>
            <GenerarEstadoCtaFecha xmlns="http://tempuri.org/">
                <usuario>'.$usuario.'</usuario>
                <token>'.$d->token.'</token>
                <reporte>'.$tipo.'</reporte>
                <cuenta>'.$cuenta.'</cuenta>
                <fecha>'.$d->fechastr.'</fecha>
            </GenerarEstadoCtaFecha>
        </s:Body>
    </s:Envelope>';

    $url = "https://ws.ss.gytcontinental.com.gt/WsBancaMTS/WsMTS.svc";

    $headersGenerar = [
        "Content-Type: text/xml; charset=utf-8",
        "SOAPAction: \"http://tempuri.org/IService1/GenerarEstadoCtaFecha\"",
        "Content-Length: " . strlen($xmlGenerar)
    ];

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $xmlGenerar);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headersGenerar);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

    $response = curl_exec($ch);

    if (curl_errno($ch)) {
        echo "Error CURL: " . curl_error($ch);
    }

    curl_close($ch);

    // Procesar la respuesta XML
    $xml = simplexml_load_string($response);

    // Registrar namespace del envelope y tempuri
    $xml->registerXPathNamespace('s', 'http://schemas.xmlsoap.org/soap/envelope/');
    $xml->registerXPathNamespace('t', 'http://tempuri.org/');

    // Buscar el nodo <respuesta>
    $respuestaNodes = $xml->xpath('//t:GenerarEstadoCtaFechaResponse/t:GenerarEstadoCtaFechaResult/respuesta');

    $estatus = new stdClass();

    if ($respuestaNodes && isset($respuestaNodes[0])) {
        $respuesta = $respuestaNodes[0];
        if ((int)$respuesta->codigo === 0) {
            $estatus->tipo = 'success';
            $estatus->exito = true;
            $estatus->mensaje = (string)$respuesta->descripcion;
        } else {
            $estatus->tipo = 'error';
            $estatus->exito = false;
            $estatus->mensaje = 'Error al generar estado de cuenta: ' . (string)$respuesta->codigo;
        }
    } else {
        $estatus->tipo = 'error';
        $estatus->exito = false;
        $estatus->mensaje = 'No se encontró nodo <respuesta> en el XML';
    }

    print json_encode($estatus);
});

$app->post('/trasladar_gyt', function () {
    set_time_limit(180);
    $db = new dbcpm();
    $d = json_decode(file_get_contents('php://input'));

    sleep(30);

    if (!isset($d->idcuenta) || empty($d->idcuenta) || !isset($d->token) || empty($d->token) || !isset($d->fechastr) || empty($d->fechastr)) {
        print json_encode([
            'tipo' => 'error',
            'exito' => false,
            'mensaje' => 'Faltan datos requeridos para trasladar el estado de cuenta: cuenta, fecha o token.'
        ]);
        return;
    }

    $usuario = $db->getOneField("SELECT usuario FROM usuario_banco WHERE id = 1");
    $cuenta = '0' . $db->getOneField("SELECT mt940 FROM banco WHERE id = $d->idcuenta");
    if (empty($cuenta) || $cuenta === '0') {
        print json_encode([
            'tipo' => 'error',
            'exito' => false,
            'mensaje' => 'La cuenta seleccionada no tiene MT940 configurado.'
        ]);
        return;
    }
    $tipo    = "940";                 // MT940

    $url = "https://ws.ss.gytcontinental.com.gt/WsBancaMTS/WsMTS.svc";

    // traslado
    $xmlTrasladar = '<?xml version="1.0" encoding="UTF-8"?>
    <s:Envelope xmlns:s="http://schemas.xmlsoap.org/soap/envelope/">
        <s:Body>
            <TrasladarEstadoCtaFecha xmlns="http://tempuri.org/">
                <usuario>'.$usuario.'</usuario>
                <token>'.$d->token.'</token>
                <reporte>'.$tipo.'</reporte>
                <cuenta>'.$cuenta.'</cuenta>
                <fecha>'.$d->fechastr.'</fecha>
            </TrasladarEstadoCtaFecha>
        </s:Body>
    </s:Envelope>';

    $headersTrasladar = [
        "Content-Type: text/xml; charset=utf-8",
        "SOAPAction: \"http://tempuri.org/IService1/TrasladarEstadoCtaFecha\"",
        "Content-Length: " . strlen($xmlTrasladar)
    ];

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $xmlTrasladar);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headersTrasladar);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

    $response = curl_exec($ch);

    if (curl_errno($ch)) {
        echo "Error CURL: " . curl_error($ch);
    }

    curl_close($ch);

    // Procesar la respuesta XML
    $xml = simplexml_load_string($response);

    // Registrar namespaces
    $xml->registerXPathNamespace('s', 'http://schemas.xmlsoap.org/soap/envelope/');
    $xml->registerXPathNamespace('t', 'http://tempuri.org/');

    // Buscar el nodo <respuesta>
    $respuestaNodes = $xml->xpath('//t:TrasladarEstadoCtaFechaResponse/t:TrasladarEstadoCtaFechaResult/respuesta');

    $estatus = new stdClass();

    if ($respuestaNodes && isset($respuestaNodes[0])) {
        $respuesta = $respuestaNodes[0];
        if ((int)$respuesta->codigo === 0) {
            $estatus->tipo = 'success';
            $estatus->exito = true;
            $estatus->mensaje = 'Archivo trasladado correctamente.';
            $estatus->archivo = (string)$respuesta->Archivo;
        } else {
            $estatus->tipo = 'error';
            $estatus->exito = false;
            $estatus->mensaje = 'Error al trasladar estado de cuenta: ' . (string)$respuesta->codigo;
        }
    } else {
        $estatus->tipo = 'error';
        $estatus->exito = false;
        $estatus->mensaje = 'No se encontró nodo <respuesta> en el XML';
    }

    print json_encode($estatus);

});

$app->post('/estadocta_gyt', function () {
    $db = new dbcpm();
    $d = json_decode(file_get_contents('php://input'));
    $estatus = new stdClass();

    // no se usa, pero para que funcione conciliacion automatica
    $dest = new SFTPConnInfo('localhost', 222, 'aponce', 'y%YgW$Qk3x#a59Su', '/');
    $src = new SFTPConnInfo('190.242.184.121', 22, 'sftpSayet', 'S3Pd25S@y3t', '/');
    $conciliacion = new ConciliacionAutomatica($src, $dest);

    $cuenta = '0' . $db->getOneField("SELECT mt940 FROM banco WHERE id = $d->idcuenta");

    $nombre = "$d->fechastr" . "$cuenta" . '.txt';
    $archivo = $d->archivo; 
    $fecha_bd = new DateTime($d->fecha);
    $fecha_bd = $fecha_bd->format('Y-m-d');
    $fecha = new DateTime($d->fecha);
    $fecha = $fecha->format('d/m/Y');

    $existe = $db->getOneField("SELECT estado_cuenta FROM estado_cuenta WHERE nombre = '$nombre'") > 0;

    if ($existe) {
        $estatus->tipo = 'info';
        $estatus->exito = false;
        $estatus->mensaje = 'El archivo de ' . $fecha . ' ya existe en la base de datos.';
    } else {
        $conciliacion->read_mt940_webservice($archivo, $nombre);

        $exito = $db->getOneField("SELECT estado_cuenta FROM estado_cuenta WHERE nombre = '$nombre'") > 0;
        if ($exito) {
            $estatus->tipo = 'success';
            $estatus->exito = true;
            $estatus->mensaje = 'Archivo de ' . $fecha . ' procesado correctamente.';
            // guardadr ultima fecha para proxima
            $db->doQuery("INSERT INTO log_ecuenta (fecha, idcuenta) VALUES ('$fecha_bd', $d->idcuenta)");
        } else {
            $estatus->tipo = 'error';
            $estatus->exito = false;
            $estatus->mensaje = 'Error al procesar el archivo, favor volver a intentar.';
        }
    }

    return print json_encode($estatus);
});

$app->get('/last_gyt/:fecha/:idcuenta', function ($fecha, $idcuenta) {
    $db = new dbcpm();

    $ultimaFecha = $db->getOneField("SELECT fecha FROM log_ecuenta WHERE fecha <= '$fecha' AND idcuenta = $idcuenta ORDER BY fecha DESC LIMIT 1");

    if ($ultimaFecha === null || $ultimaFecha === false || $ultimaFecha === '') {
        $ultimaFecha = $fecha;
    }

    print json_encode($ultimaFecha);
});

function ordenAscendente(&$array, $dateField) {
    usort($array, function($a, $b) use ($dateField) {
        return strtotime($a->$dateField) - strtotime($b->$dateField);
    });
}

function insertarBitacora ($db, $idorigen, $origen, $idusuario, $movimiento, $antes = null) {
    if ($idorigen == 0 || $origen == 0 || $idusuario == 0 || $movimiento == '') {
        return;
    }

    $resultado = $db->getQuery("SELECT * FROM tranban WHERE id = $idorigen");
    $despues = isset($resultado[0]) ? $resultado[0] : null;

    $query = "INSERT INTO bitacora(idorigen, origen, fecha, idusuario, movimiento, antes, despues) VALUES 
    ($idorigen, $origen, DATE_FORMAT(NOW(), '%Y-%m-%d'), $idusuario, '$movimiento', " 
    . ($antes ? "'" . json_encode($antes) . "'" : 'NULL') . ", " . ($despues !== null ? "'" . json_encode($despues) . "'" : 'NULL') . ")";
    $db->doQuery($query);
}

$app->run();