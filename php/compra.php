<?php
require 'vendor/autoload.php';
require_once 'db.php';

$plantillas = $_SERVER["DOCUMENT_ROOT"] . "/pages";

$app = new \Slim\Slim(array('templates.path' => $plantillas));
$app->response->headers->set('Content-Type', 'application/json');

//API para compras
$app->get('/lstcomras/:idempresa', function($idempresa){
    $db = new dbcpm();
    $query = "SELECT a.id, a.idempresa, d.nomempresa, a.idproveedor, b.nombre AS nomproveedor, a.serie, a.documento, a.fechaingreso, a.mesiva, ";
    $query.= "a.fechafactura, a.idtipocompra, c.desctipocompra, a.conceptomayor, a.creditofiscal, a.extraordinario, a.fechapago, a.ordentrabajo, ";
    $query.= "a.totfact, a.noafecto, a.subtotal, a.iva, IF(ISNULL(e.cantpagos), 0, e.cantpagos) AS cantpagos, a.idmoneda, a.tipocambio, f.simbolo AS moneda, ";
    $query.= "a.idtipofactura, g.desctipofact AS tipofactura, a.isr, a.idtipocombustible, h.descripcion AS tipocombustible, a.galones, a.idp, ";
    $query.= "a.noformisr, a.noaccisr, a.fecpagoformisr, a.mesisr, a.anioisr, g.siglas, a.idproyecto, a.nombrerecibo ";
    $query.= "FROM compra a INNER JOIN proveedor b ON b.id = a.idproveedor INNER JOIN tipocompra c ON c.id = a.idtipocompra ";
    $query.= "INNER JOIN empresa d ON d.id = a.idempresa LEFT JOIN ( SELECT a.idcompra, COUNT(a.idtranban) AS cantpagos	";
    $query.= "FROM detpagocompra a INNER JOIN tranban b ON b.id = a.idtranban INNER JOIN banco c ON c.id = b.idbanco ";
    $query.= "INNER JOIN tipomovtranban d ON d.abreviatura = b.tipotrans INNER JOIN moneda e ON e.id = c.idmoneda ";
    $query.= "GROUP BY a.idcompra) e ON a.id = e.idcompra LEFT JOIN moneda f ON f.id = a.idmoneda LEFT JOIN tipofactura g ON g.id = a.idtipofactura ";
    $query.= "LEFT JOIN tipocombustible h ON h.id = a.idtipocombustible ";
    $query.= "WHERE a.idempresa = ".$idempresa." AND a.idreembolso = 0 ";
    $query.= "ORDER BY a.fechapago, b.nombre";
    print $db->doSelectASJson($query);
});

$app->post('/lstcomprasfltr', function(){
    $d = json_decode(file_get_contents('php://input'));
    $db = new dbcpm();

    if(!isset($d->idot)){ $d->idot = 0; }

    $query = "SELECT a.id, a.idempresa, d.nomempresa, a.idproveedor, b.nombre AS nomproveedor, a.serie, a.documento, a.fechaingreso, a.mesiva, ";
    $query.= "a.fechafactura, a.idtipocompra, c.desctipocompra, a.conceptomayor, a.creditofiscal, a.extraordinario, a.fechapago, a.ordentrabajo, ";
    $query.= "a.totfact, a.noafecto, a.subtotal, a.iva, IF(ISNULL(e.cantpagos), 0, e.cantpagos) AS cantpagos, a.idmoneda, a.tipocambio, f.simbolo AS moneda, ";
    $query.= "a.idtipofactura, g.desctipofact AS tipofactura, a.isr, a.idtipocombustible, h.descripcion AS tipocombustible, a.galones, a.idp, ";
    $query.= "a.noformisr, a.noaccisr, a.fecpagoformisr, a.mesisr, a.anioisr, g.siglas, a.idproyecto, a.idunidad, a.nombrerecibo, a.pendiente, ";
    $query.= "a.firmaelectronica, i.url, a.carga ";
    $query.= "FROM compra a INNER JOIN proveedor b ON b.id = a.idproveedor LEFT JOIN tipocompra c ON c.id = a.idtipocompra ";
    $query.= "INNER JOIN empresa d ON d.id = a.idempresa LEFT JOIN ( SELECT a.idcompra, COUNT(a.idtranban) AS cantpagos	";
    $query.= "FROM detpagocompra a INNER JOIN tranban b ON b.id = a.idtranban INNER JOIN banco c ON c.id = b.idbanco ";
    $query.= "INNER JOIN tipomovtranban d ON d.abreviatura = b.tipotrans INNER JOIN moneda e ON e.id = c.idmoneda ";
    $query.= "GROUP BY a.idcompra) e ON a.id = e.idcompra LEFT JOIN moneda f ON f.id = a.idmoneda LEFT JOIN tipofactura g ON g.id = a.idtipofactura ";
    $query.= "LEFT JOIN tipocombustible h ON h.id = a.idtipocombustible LEFT JOIN certificador_fel i ON i.id = a.idcertificador ";
    $query.= "WHERE a.idempresa = ".$d->idempresa." AND a.idreembolso = 0 ";
    $query.= $d->fdelstr != '' ? "AND a.fechafactura >= '$d->fdelstr' " : "" ;
    $query.= $d->falstr != '' ? "AND a.fechafactura <= '$d->falstr' " : "" ;
    $query.= (int)$d->idot == 0 ? '' : "AND a.ordentrabajo = $d->idot ";
    $query.= "ORDER BY a.pendiente DESC, a.fechapago, b.nombre";
    // print $query;
    print $db->doSelectASJson($query);
});

$app->get('/getcompra/:idcompra(/:idot)', function($idcompra, $idot = 0){
    $db = new dbcpm();
    $idcompra = (int)$idcompra;
    $idot = (int)$idot;
    $query = "SELECT a.id, a.idempresa, d.nomempresa, a.idproveedor, b.nombre AS nomproveedor, a.serie, a.documento, a.fechaingreso, ";
    $query.= "a.mesiva, a.fechafactura, a.idtipocompra, c.desctipocompra, a.conceptomayor, a.creditofiscal, a.extraordinario, a.fechapago, ";
    $query.= "a.ordentrabajo, a.totfact, a.noafecto, a.subtotal, a.iva, a.idmoneda, a.tipocambio, f.simbolo AS moneda, ";
    $query.= "a.idtipofactura, g.desctipofact AS tipofactura, a.isr, a.idtipocombustible, h.descripcion AS tipocombustible, a.galones, a.idp, ";
    $query.= "a.noformisr, a.noaccisr, a.fecpagoformisr, a.mesisr, a.anioisr, g.siglas, a.idproyecto, a.idunidad, a.nombrerecibo, a.alcontado, ";
    $query.= "i.idservicio, i.preciouni, i.lecturaini, i.lecturafin, i.fechafin, i.fechaini, a.retiva, j.idformiva, ";
    $query.= "j.idcompra AS idcompraiva, j.noform AS noformiva, j.noacceso AS noaccesoiva, j.fecha AS fechaiva, j.mes AS formmesiva, j.anio AS anioiva, ";
    $query.= "a.idusuario, a.ultusuario, a.pendiente ";
    $query.= "FROM compra a INNER JOIN proveedor b ON b.id = a.idproveedor LEFT JOIN tipocompra c ON c.id = a.idtipocompra ";
    $query.= "INNER JOIN empresa d ON d.id = a.idempresa LEFT JOIN moneda f ON f.id = a.idmoneda LEFT JOIN tipofactura g ON g.id = a.idtipofactura ";
    $query.= "LEFT JOIN tipocombustible h ON h.id = a.idtipocombustible LEFT JOIN compserv i ON i.idcompra = a.id ";
    $query.= "LEFT JOIN formiva j ON j.idcompra = a.id ";
    $query.= "WHERE ";

    if($idcompra > 0 && $idot == 0) {
        $query.= "a.id = $idcompra";
    } else if($idcompra == 0 && $idot > 0) {
        $query.= "a.ordentrabajo = $idot";
    } else if($idcompra > 0 && $idot > 0) {
        $query.= "a.id = $idcompra AND a.ordentrabajo = $idot";
    }
    
    print $db->doSelectASJson($query);
});

$app->post('/chkexiste', function(){
    $d = json_decode(file_get_contents('php://input'));
    $db = new dbcpm();
    $query = "SELECT TRIM(b.nombre) AS proveedor, TRIM(b.nit) AS nit, TRIM(a.serie) AS serie, a.documento, TRIM(c.nomempresa) AS empresa, TRIM(c.abreviatura) AS abreviaempresa, 1 AS existe ";
    $query.= "FROM compra a INNER JOIN proveedor b ON b.id = a.idproveedor INNER JOIN empresa c ON c.id = a.idempresa ";
    $query.= "WHERE a.idreembolso = 0 AND a.idproveedor = $d->idproveedor AND TRIM(a.serie) = '".trim($d->serie)."' AND a.documento = $d->documento ";
    $query.= "UNION ";
    $query.= "SELECT TRIM(a.proveedor) AS proveedor, TRIM(a.nit) AS nit, TRIM(a.serie) AS serie, a.documento, TRIM(c.nomempresa) AS empresa, TRIM(c.abreviatura) AS abreviaempresa, 1 AS existe ";
    $query.= "FROM compra a INNER JOIN empresa c ON c.id = a.idempresa ";
    $query.= "WHERE a.idreembolso > 0 AND TRIM(a.nit) = '".trim($d->nit)."' AND TRIM(a.serie) = '".trim($d->serie)."' AND a.documento = $d->documento";
    $existentes = $db->getQuery($query);
    if(count($existentes) > 0){
        print json_encode($existentes[0]);
    }else{
        print json_encode(['existe' => '0']);
    }
});

$app->post('/buscar', function(){
    $d = json_decode(file_get_contents('php://input'));
    $db = new dbcpm();

    $query = "SELECT a.id, a.idempresa, b.nomempresa AS empresa, b.abreviatura AS abreviaempresa, a.idreembolso, c.beneficiario, c.finicio AS finireem, c.ffin AS ffinreem,
    IF(a.idreembolso = 0, 'N/A', IF(c.estatus = 1, 'ABIERTO', 'CERRADO')) AS estatusreembolso, a.idtipofactura, d.desctipofact AS tipofactura, a.idproveedor, 
    IF(e.id IS NULL, a.proveedor, e.nombre) AS proveedor, IF(e.id IS NULL, a.nit, e.nit) AS nit, a.serie, a.documento, 
    DATE_FORMAT(a.fechafactura, '%d/%m/%Y') AS fechafactura, DATE_FORMAT(a.fechaingreso, '%d/%m/%Y') AS fechaingreso, DATE_FORMAT(a.fechapago, '%d/%m/%Y') AS fechapago,
    a.mesiva, a.idtipocompra, f.desctipocompra AS tipocompra, a.conceptomayor AS concepto, IF(a.creditofiscal = 1, 'SI', '') AS creditofiscal, 
    IF(a.extraordinario = 1, 'SI', '') AS extraordinario, a.totfact, a.noafecto, a.subtotal, a.iva, a.isr, a.idtipocombustible, g.descripcion AS tipocombustible, a.galones,
    a.idp, a.idmoneda, h.simbolo AS moneda, a.tipocambio, i.tranban, a.idproyecto, a.ordentrabajo, a.idunidad, a.nombrerecibo ";
    $query.= "FROM compra a LEFT JOIN empresa b ON b.id = a.idempresa LEFT JOIN reembolso c ON c.id = a.idreembolso LEFT JOIN tipofactura d ON d.id = a.idtipofactura 
    LEFT JOIN proveedor e ON e.id = a.idproveedor LEFT JOIN tipocompra f ON f.id = a.idtipocompra LEFT JOIN tipocombustible g ON g.id = a.idtipocombustible 
    LEFT JOIN moneda h ON h.id = a.idmoneda LEFT JOIN (
    SELECT detpagocompra.idcompra, TRIM(GROUP_CONCAT(DISTINCT CONCAT(TRIM(banco.siglas),  '-', TRIM(moneda.simbolo),  ' / ', TRIM(tranban.tipotrans), tranban.numero) SEPARATOR ', ')) AS tranban
    FROM detpagocompra
    INNER JOIN tranban ON tranban.id = detpagocompra.idtranban
    INNER JOIN banco ON banco.id = tranban.idbanco
    INNER JOIN moneda ON moneda.id = banco.idmoneda
    WHERE detpagocompra.esrecprov = 0
    GROUP BY detpagocompra.idcompra
    ) i ON a.id = i.idcompra ";
    $query.= "WHERE a.$d->qfecha >= '$d->fdelstr' AND a.$d->qfecha <= '$d->falstr' ";
    $query.= $d->proveedor != '' ? "AND (e.nombre LIKE '%$d->proveedor%' OR a.proveedor LIKE '%$d->proveedor%') " : "";
    $query.= $d->nit != '' ? "AND (e.nit LIKE '%$d->nit%' OR a.nit LIKE '%$d->nit%') " : "";
    $query.= $d->concepto != '' ? "AND a.conceptomayor LIKE '%$d->concepto%' " : "";
    $query.= $d->idempresa != '' ? "AND a.idempresa IN($d->idempresa) " : "";
    $query.= trim($d->serie) != '' ? "AND TRIM(a.serie) LIKE '%".trim($d->serie)."%' " : "";
    $query.= (int)$d->documento > 0 ? "AND a.documento = $d->documento ": "";
    $query.= "ORDER BY $d->orderby";

    print $db->doSelectASJson($query);
});

$app->post('/updproycomp', function(){
    $d = json_decode(file_get_contents('php://input'));
    $db = new dbcpm();
    $query = "UPDATE compra SET idproyecto = $d->idproyecto WHERE id = $d->idcompra";
    $db->doQuery($query);
});

function insertaDetalleContable($d, $idorigen){
    $db = new dbcpm();
    $origen = 2;

    //Validación de la moneda de la factura
    $query = "SELECT eslocal FROM moneda WHERE id = $d->idmoneda";
    $esLocal = (int)$db->getOneField($query) === 1;
    $d->tipocambio = $esLocal ? 1.00 : $d->tipocambio;
    //Fin de la validación de la moneda de la factura

    //Inicia inserción automática de detalle contable de la factura
    $ctagastoprov = (int)$d->ctagastoprov;
    $ctaivaporpagar = (int)$db->getOneField("SELECT idcuentac FROM tipocompra WHERE id = ".$d->idtipocompra);
    if($ctaivaporpagar == 0){ $ctaivaporpagar = (int)$db->getOneField("SELECT idcuentac FROM detcontempresa WHERE idempresa = ".$d->idempresa." AND idtipoconfig = 2"); }

    $esAnticipo = false;
    if((int)$d->idcheque > 0){
        $esAnticipo = (int)$db->getOneField("SELECT anticipo FROM tranban WHERE id = $d->idcheque") === 1;
    }

    $ctaproveedores = (int)$db->getOneField("SELECT a.idcxp FROM detcontprov a INNER JOIN cuentac b ON b.id = a.idcxp WHERE a.idproveedor = $d->idproveedor AND b.idempresa = $d->idempresa LIMIT 1");    
    if(!($ctaproveedores > 0)) {
        $ctaproveedores = (int)$db->getOneField("SELECT idcuentac FROM detcontempresa WHERE idempresa = $d->idempresa AND idtipoconfig = 3");
    }

    if($esAnticipo) {
        $ctaproveedores = (int)$db->getOneField("SELECT idcuentac FROM detcontempresa WHERE idempresa = $d->idempresa AND idtipoconfig = 5");
    }    

    $esnota = (int)$db->getOneField("SELECT notas FROM tipofactura WHERE id = $d->idtipofactura") === 1;
    $ctaisrretenido = (int)$db->getOneField("SELECT idcuentac FROM detcontempresa WHERE idempresa = ".$d->idempresa." AND idtipoconfig = 8");
    $ctaidp = (int)$db->getOneField("SELECT idcuentac FROM detcontempresa WHERE idempresa = ".$d->idempresa." AND idtipoconfig = 9");
    $ctaivaretener = (int)$db->getOneField("SELECT idcuentac FROM detcontempresa WHERE idempresa = $d->idempresa AND idtipoconfig = 28");
    $d->conceptoprov.= ", ".$d->serie." - ".$d->documento;
    $d->idp = (float)$d->idp;

    if (!$esnota) {
        
        if($ctagastoprov > 0){
            $query = "INSERT INTO detallecontable(origen, idorigen, idcuenta, debe, haber, conceptomayor) VALUES(";
            $query.= $origen.", ".$idorigen.", ".$ctagastoprov.", ".round((((float)$d->subtotal - $d->idp) * (float)$d->tipocambio), 2).", 0.00, '".$d->conceptomayor."')";
            $db->doQuery($query);
        }

        if($ctaivaporpagar > 0 && (float)$d->iva > 0){
            $query = "INSERT INTO detallecontable(origen, idorigen, idcuenta, debe, haber, conceptomayor) VALUES(";
            $query.= $origen.", ".$idorigen.", ".$ctaivaporpagar.", ".round(((float)$d->iva * (float)$d->tipocambio), 2).", 0.00, '".$d->conceptomayor."')";
            $db->doQuery($query);
        }

        if($ctaisrretenido > 0 && $d->isr > 0){
            $query = "INSERT INTO detallecontable(origen, idorigen, idcuenta, debe, haber, conceptomayor) VALUES(";
            $query.= $origen.", ".$idorigen.", ".$ctaisrretenido.", 0.00, ".round(((float)$d->isr * (float)$d->tipocambio), 2).", '".$d->conceptomayor."')";
            $db->doQuery($query);
        }

        if($ctaivaretener > 0 && $d->retIva > 0){
            $query = "INSERT INTO detallecontable(origen, idorigen, idcuenta, debe, haber, conceptomayor) VALUES(";
            $query.= $origen.", ".$idorigen.", ".$ctaivaretener.", 0.00, ".round(((float)$d->retIva * (float)$d->tipocambio), 2).", '".$d->conceptomayor."')";
            $db->doQuery($query);
        }

        if($ctaidp > 0 && $d->idp > 0){
            $query = "INSERT INTO detallecontable(origen, idorigen, idcuenta, debe, haber, conceptomayor) VALUES(";
            $query.= $origen.", ".$idorigen.", ".$ctaidp.", ".round(((float)$d->idp * (float)$d->tipocambio), 2).", 0.00, '".$d->conceptomayor."')";
            $db->doQuery($query);
        }

        if($ctaproveedores > 0){
            $query = "INSERT INTO detallecontable(origen, idorigen, idcuenta, debe, haber, conceptomayor) VALUES(";
            $query.= $origen.", ".$idorigen.", ".$ctaproveedores.", 0.00, ".round((((float)$d->totfact - $d->isr - $d->retIva) * (float)$d->tipocambio), 2).", '".$d->conceptomayor."')";
            $db->doQuery($query);
        }

        // NIT 330651-8 EMPAGUGA alcatarillado empeagua
        $esempagua = $db->getOneField("SELECT TRIM(nit) FROM proveedor WHERE id = $d->idproveedor") == trim('330651-8');
        if ($esempagua && $d->noafecto > 0 ) {
            $ctaempagua = $db->getOneField("SELECT idcuentac FROM detcontempresa WHERE idempresa = ".$d->idempresa." AND idtipoconfig = 29");
            if ($ctaempagua > 0) {
                $query = "INSERT INTO detallecontable(origen, idorigen, idcuenta, debe, haber, conceptomayor) VALUES(";
                $query.= $origen.", ".$idorigen.", ".$ctaempagua.", ".round(((float)$d->noafecto * (float)$d->tipocambio), 2).", 0.00, '".$d->conceptomayor."')";
                $db->doQuery($query);
            }
        }
    } else {
        if($ctagastoprov > 0){
            $query = "INSERT INTO detallecontable(origen, idorigen, idcuenta, haber, debe, conceptomayor) VALUES(";
            $query.= $origen.", ".$idorigen.", ".$ctagastoprov.", ".round((((float)$d->subtotal - $d->idp) * (float)$d->tipocambio), 2).", 0.00, '".$d->conceptomayor."')";
            $db->doQuery($query);
        }
    
        if($ctaivaporpagar > 0 && (float)$d->iva > 0){
            $query = "INSERT INTO detallecontable(origen, idorigen, idcuenta, haber, debe, conceptomayor) VALUES(";
            $query.= $origen.", ".$idorigen.", ".$ctaivaporpagar.", ".round(((float)$d->iva * (float)$d->tipocambio), 2).", 0.00, '".$d->conceptomayor."')";
            $db->doQuery($query);
        }
    
        if($ctaisrretenido > 0 && $d->isr > 0){
            $query = "INSERT INTO detallecontable(origen, idorigen, idcuenta, haber, debe, conceptomayor) VALUES(";
            $query.= $origen.", ".$idorigen.", ".$ctaisrretenido.", 0.00, ".round(((float)$d->isr * (float)$d->tipocambio), 2).", '".$d->conceptomayor."')";
            $db->doQuery($query);
        }

        if($ctaisrretenido > 0 && $d->isr > 0){
            $query = "INSERT INTO detallecontable(origen, idorigen, idcuenta, haber, debe, conceptomayor) VALUES(";
            $query.= $origen.", ".$idorigen.", ".$ctaivaretener.", 0.00, ".round(((float)$d->retIva * (float)$d->tipocambio), 2).", '".$d->conceptomayor."')";
            $db->doQuery($query);
        }
    
        if($ctaidp > 0 && $d->idp > 0){
            $query = "INSERT INTO detallecontable(origen, idorigen, idcuenta, haber, debe, conceptomayor) VALUES(";
            $query.= $origen.", ".$idorigen.", ".$ctaidp.", ".round(((float)$d->idp * (float)$d->tipocambio), 2).", 0.00, '".$d->conceptomayor."')";
            $db->doQuery($query);
        }
    
        if($ctaproveedores > 0){
            $query = "INSERT INTO detallecontable(origen, idorigen, idcuenta, haber, debe, conceptomayor) VALUES(";
            $query.= $origen.", ".$idorigen.", ".$ctaproveedores.", 0.00, ".round((((float)$d->totfact - $d->isr - $d->retIva) * (float)$d->tipocambio), 2).", '".$d->conceptomayor."')";
            $db->doQuery($query); 
        }

        // NIT 330651-8 EMPAGUGA alcatarillado empeagua
        $esempagua = $db->getOneField("SELECT TRIM(nit) FROM proveedor WHERE id = $d->idproveedor") == trim('330651-8');
        if ($esempagua && $d->noafecto > 0 ) {
            $ctaempagua = $db->getOneField("SELECT idcuentac FROM detcontempresa WHERE idempresa = ".$d->idempresa." AND idtipoconfig = 29");
            if ($ctaempagua > 0) {
                $query = "INSERT INTO detallecontable(origen, idorigen, idcuenta, haber, debe, conceptomayor) VALUES(";
                $query.= $origen.", ".$idorigen.", ".$ctaempagua.", ".round(((float)$d->noafecto * (float)$d->tipocambio), 2).", 0.00, '".$d->conceptomayor."')";
                $db->doQuery($query);
            }
        }
    }

    //Agregado para la tasa municipal EEGSA. Solo va a funcionar con el nit 32644-5
    $nit = $db->getOneField("SELECT TRIM(nit) FROM proveedor WHERE id = $d->idproveedor");
    if(trim($nit) == '32644-5' && (float)$d->noafecto != 0){
        $ctaeegsa = (int)$db->getOneField("SELECT idcuentac FROM detcontempresa WHERE idempresa = ".$d->idempresa." AND idtipoconfig = 12");
        if($ctaeegsa > 0){
            $query = "INSERT INTO detallecontable(origen, idorigen, idcuenta, debe, haber, conceptomayor) VALUES(";
            $query.= $origen.", ".$idorigen.", ".$ctaeegsa.", ".round(((float)$d->noafecto * (float)$d->tipocambio), 2).", 0.00, '".$d->conceptomayor."')";
            $db->doQuery($query);
        }
    }

    $url = 'http://localhost/php/fixdescuadrecompra.php/fix';
    $dataa = ['idfactura' => $idorigen];
    $db->CallJSReportAPI('POST', $url, json_encode($dataa));
};

function generaDetalleProyecto($db, $lastid){
    $query = "SELECT idproyecto FROM compra WHERE id = $lastid";
    $idproyecto = (int)$db->getOneField($query);
    $query = "SELECT idunidad FROM compra WHERE id = $lastid";
    $idunidad = (int)$db->getOneField($query);
    $query = "SELECT a.idcuenta, IF(a.debe = 0.00, a.haber, a.debe) AS debe FROM detallecontable a INNER JOIN cuentac b ON b.id = a.idcuenta 
    WHERE a.origen = 2 AND a.idorigen = $lastid AND (b.codigo LIKE '5%' OR b.codigo LIKE '6%')";
    $gastos = $db->getQuery($query);
    $cntGastos = count($gastos);
    if($idproyecto > 0 && $cntGastos > 0){
        for($i = 0; $i < $cntGastos; $i++){
            $gasto = $gastos[$i];
            $query = "INSERT INTO compraproyecto(idcompra, idproyecto, idunidad, idcuentac, monto) VALUES(";
            $query.= "$lastid, $idproyecto, $idunidad, $gasto->idcuenta, $gasto->debe";
            $query.= ")";
            $db->doQuery($query);
        }
    }
};

function atarChequeAFactura($db, $d, $idfactura) {
    if((int)$d->idcheque > 0) {
        $query = "UPDATE tranban SET idfact = $idfactura WHERE id = $d->idcheque";
        $db->doQuery($query);        

        $query = "SELECT a.id, b.idmoneda, a.monto, c.eslocal ";
        $query.= "FROM tranban a INNER JOIN banco b ON b.id = a.idbanco INNER JOIN moneda c ON c.id = b.idmoneda ";
        $query.= "WHERE a.id = $d->idcheque";
        $datosCheque = $db->getQuery($query)[0];

        $montoAInsertar = (float)$datosCheque->monto;

        $esLocalMonedaFact = (int)$db->getOneField("SELECT eslocal FROM moneda WHERE id = $d->idmoneda") === 1;

        if((int)$datosCheque->idmoneda !== (int)$d->idmoneda) {
            if((int)$datosCheque->eslocal === 1 && !$esLocalMonedaFact) {
                $montoAInsertar = round((float)$datosCheque->monto / (float)$d->tipocambio, 2);
            } else {
                $montoAInsertar = round((float)$datosCheque->monto * (float)$d->tipocambio, 2);
            }
        }
        
        $query = "INSERT INTO detpagocompra(idcompra, idtranban, monto, esrecprov) VALUES($idfactura, $d->idcheque, $montoAInsertar, 0)";
        $db->doQuery($query);
    }
}

$app->post('/c', function(){
    $d = json_decode(file_get_contents('php://input'));
    $db = new dbcpm();


    $d->retiva_manual = isset($d->retiva_manual) ? (int)$d->retiva_manual : 0;
    $d->isr_manual    = isset($d->isr_manual) ? (int)$d->isr_manual : 0;
    
    // IVA manual
    if ($d->retiva_manual === 1 && (float)$d->tipocambio > 0) {
        $d->retIva = (float)$d->retiva / (float)$d->tipocambio;
    } else {
        $d->retIva = 0.00; // recalculará automáticamente más abajo si aplica
    }
    
    // ISR manual
    if ($d->isr_manual === 1 && (float)$d->tipocambio > 0) {
        $d->isr = (float)$d->isr / (float)$d->tipocambio;
    } else {
        $d->isr = 0.00; // recalculará automáticamente más abajo si aplica
    }

    if(!isset($d->idunidad)){ $d->idunidad = 0; }
    if(!isset($d->nombrerecibo)){ $d->nombrerecibo = 'NULL'; } else { $d->nombrerecibo = "'$d->nombrerecibo'"; }
    if(!isset($d->idcheque)){ $d->idcheque = 0; }
    $d->tipocambio = $d->tipocambio > 0 ? $d->tipocambio : 1.00;

    $calcisr = false;
    

        // ver si empresa es retenedora
        $empresaRet = (int)$db->getOneField("SELECT retenedora FROM empresa WHERE id = $d->idempresa") === 1;
        // ver si proveedor es peque cont.
        $esPeque = (int)$db->getOneField("SELECT pequeniocont FROM proveedor WHERE id = $d->idproveedor") === 1;
        // ver si el proveedor esta marcado como retenedor
        $esRet = (int)$db->getOneField("SELECT retensioniva FROM proveedor WHERE id = $d->idproveedor ") === 1;
        $esLocalMonedaFact = (int)$db->getOneField("SELECT eslocal FROM moneda WHERE id = $d->idmoneda") === 1;
        $esNota = (int)$db->getOneField("SELECT notas FROM tipofactura WHERE id = $d->idtipofactura") === 1;

    if ($d->retiva_manual != 1 && !$esNota) {
        // if((int)$d->idtipofactura !== 5) {
            $calcisr = (int)$db->getOneField("SELECT retensionisr FROM proveedor WHERE id = ".$d->idproveedor) === 1;

            // si la empresa es retenedora y el proveedor no es retenedor retener iva
            if (($empresaRet && !$esRet) && (($d->totfact - $d->noafecto) * $d->tipocambio) >= 2500 && !$esPeque) {
                $d->retIva = $db->retIVA((float)$d->iva, 0.15, 1, $esLocalMonedaFact);
            } else if (($empresaRet && !$esRet) && (($d->totfact - $d->noafecto) * $d->tipocambio) >= 2500 && $esPeque) {
                $d->retIva = $db->retIVA((float)$d->totfact, 0.05, 1, $esLocalMonedaFact);
            }
        // }
    }

    
    if (!$d->isr_manual) {
        if ($esLocalMonedaFact) {
            $d->isr = !$calcisr ? 0.00 : $db->calculaISR((float)$d->subtotal);
        } else {
            $d->isr = !$calcisr ? 0.00 : round(($db->calculaISR((float)$d->subtotal * (float)$d->tipocambio)) / (float)$d->tipocambio, 2);
        }
    }

    $query = "INSERT INTO compra(idempresa, idproveedor, serie, documento, fechaingreso, mesiva, fechafactura, idtipocompra, ";
    $query.= "conceptomayor, creditofiscal, extraordinario, fechapago, ordentrabajo, totfact, noafecto, subtotal, iva, retiva, idmoneda, tipocambio, ";
    $query.= "idtipofactura, isr, idtipocombustible, galones, idp, idproyecto, idunidad, nombrerecibo, alcontado, idusuario) ";
    $query.= "VALUES(".$d->idempresa.", ".$d->idproveedor.", '".$d->serie."', ".$d->documento.", '".$d->fechaingresostr."', ".$d->mesiva.", '".$d->fechafacturastr."', ";
    $query.= $d->idtipocompra.", '".$d->conceptomayor."', ".$d->creditofiscal.", ".$d->extraordinario.", '".$d->fechapagostr."', ".$d->ordentrabajo.", ";
    $query.= $d->totfact.", ".$d->noafecto.", ".$d->subtotal.", ".$d->iva.", ".$d->retIva.", ".$d->idmoneda.", ".$d->tipocambio.", ".$d->idtipofactura.", ".$d->isr.", ";
    $query.= $d->idtipocombustible.", ".$d->galones.", ".$d->idp.", $d->idproyecto, $d->idunidad, $d->nombrerecibo, $d->alcontado, $d->idusuario";
    $query.= ")";
    $db->doQuery($query);

    $lastid = $db->getLastId();
    if((int)$lastid > 0){
        // insertar bitacora ($idorigen, $origen, $idusuario, $movimiento) 
        insertarBitacora($db, $lastid, 2, $d->idusuario, 'C');
        //Inicia inserción automática de detalle contable de la factura
        insertaDetalleContable($d, $lastid);
        //Fin de inserción automática de detalle contable de la factura
        generaDetalleProyecto($db, $lastid);
        atarChequeAFactura($db, $d, $lastid);
        if ($d->iddocliquida != null) {
            generarDetalleNota($db, $d, $lastid);
        }
        if (isset($d->idservicio)) {
            generarDetalleServicio($db, $d, $lastid);
        }
    }

    print json_encode(['lastid' => $lastid]);
});

$app->post('/u', function(){
    $d = json_decode(file_get_contents('php://input'));
    $db = new dbcpm();

    $d->retiva_manual = isset($d->retiva_manual) ? (int)$d->retiva_manual : 0;
    $d->isr_manual    = isset($d->isr_manual) ? (int)$d->isr_manual : 0;
    
    // IVA manual
    if ($d->retiva_manual === 1 && (float)$d->tipocambio > 0) {
        $d->retIva = (float)$d->retiva / (float)$d->tipocambio;
    } else {
        $d->retIva = 0.00; // recalculará automáticamente más abajo si aplica
    }
    
    // ISR manual
    if ($d->isr_manual === 1 && (float)$d->tipocambio > 0) {
        $d->isr = (float)$d->isr / (float)$d->tipocambio;
    } else {
        $d->isr = 0.00; // recalculará automáticamente más abajo si aplica
    }

    if(!isset($d->idunidad)){ $d->idunidad = 0; }
    if(!isset($d->nombrerecibo)){ $d->nombrerecibo = 'NULL'; } else { $d->nombrerecibo = "'$d->nombrerecibo'"; }
    if(!isset($d->idcheque)){ $d->idcheque = 0; }
    $d->decimal_isr = !isset($d->decimal_isr) ? 2 : $d->decimal_isr;
    $decimal_iva = !isset($d->decimal_iva) ? 2 : $d->decimal_iva;
    $d->tipocambio = $d->tipocambio > 0 ? $d->tipocambio : 1.00;

    $calcisr = false;
    

        // ver si empresa es retenedora
        $empresaRet = (int)$db->getOneField("SELECT retenedora FROM empresa WHERE id = $d->idempresa") === 1;
        // ver si proveedor es peque cont.
        $esPeque = (int)$db->getOneField("SELECT pequeniocont FROM proveedor WHERE id = $d->idproveedor") === 1;
        // ver si proveedor es retenedor
        $esRet = (int)$db->getOneField("SELECT retensioniva FROM proveedor WHERE id = $d->idproveedor ") === 1;
        $esLocalMonedaFact = (int)$db->getOneField("SELECT eslocal FROM moneda WHERE id = $d->idmoneda") === 1;
        $calcisr = (int)$db->getOneField("SELECT retensionisr FROM proveedor WHERE id = ".$d->idproveedor) === 1;
        $esNota = (int)$db->getOneField("SELECT notas FROM tipofactura WHERE id = $d->idtipofactura") === 1;

    if ($d->retiva_manual != 1 && !$esNota) {
        // if((int)$d->idtipofactura !== 5) {
            // si la empresa es retenedora y el proveedor no es retenedor retener iva
            if (($empresaRet && !$esRet) && (($d->totfact - $d->noafecto) * $d->tipocambio) >= 2500 && !$esPeque) {
                $d->retIva = $db->retIVA((float)$d->iva, 0.15, 1, $esLocalMonedaFact);
            } else if (($empresaRet && !$esRet) && (($d->totfact - $d->noafecto) * $d->tipocambio) >= 2500 && $esPeque) {
                $d->retIva = $db->retIVA((float)$d->totfact, 0.05, 1, $esLocalMonedaFact);
            }
        // }
    }

    
    if (!$d->isr_manual) {
        if ($esLocalMonedaFact) {
            $d->isr = !$calcisr ? 0.00 : $db->calculaISR((float)$d->subtotal);
        } else {
            $d->isr = !$calcisr ? 0.00 : round(($db->calculaISR((float)$d->subtotal * (float)$d->tipocambio)) / (float)$d->tipocambio, 2);
        }
    }

    $antes = $db->getQuery("SELECT * FROM compra WHERE id = ".$d->id)[0];

    $query = "UPDATE compra SET ";
    $query.= "idproveedor = ".$d->idproveedor.", serie = '".$d->serie."', documento = ".$d->documento.", fechaingreso = '".$d->fechaingresostr."', ";
    $query.= "mesiva = ".$d->mesiva.", fechafactura = '".$d->fechafacturastr."', idtipocompra = ".$d->idtipocompra.", conceptomayor =  '".$d->conceptomayor."', ";
    $query.= "creditofiscal = ".$d->creditofiscal.", extraordinario = ".$d->extraordinario.", fechapago = '".$d->fechapagostr."', ordentrabajo = ".$d->ordentrabajo.", ";
    $query.= "totfact = ".$d->totfact.", noafecto = ".$d->noafecto.", subtotal = ".$d->subtotal.", iva = ".$d->iva.", ";
    $query.= "idmoneda = ".$d->idmoneda.", tipocambio = ".$d->tipocambio.", idtipofactura = ".$d->idtipofactura.", isr = ".$d->isr.", ";
    $query.= "idtipocombustible = ".$d->idtipocombustible.", galones = ".$d->galones.", idp = ".$d->idp.", idproyecto = $d->idproyecto, idunidad = $d->idunidad, ";
    $query.= "nombrerecibo = $d->nombrerecibo, alcontado = $d->alcontado, retiva = $d->retIva, ultusuario = $d->idusuario, pendiente = 0 ";
    $query.= "WHERE id = ".$d->id;
    $db->doQuery($query);

    $origen = 2;
    $idorigen = (int)$d->id;
    $query = "DELETE FROM detallecontable WHERE origen = ".$origen." AND idorigen = ".$idorigen;
    $db->doQuery($query);

    if ($d->iddocliquida != NULL) {
        $query = "DELETE FROM detnotacompra WHERE idnota = $d->id ";
        $db->doQuery($query);
        $lastid = $d->id;
        generarDetalleNota($db, $d, $lastid);
    }

    if ($d->idservicio != null) {
        $query = "DELETE FROM compserv WHERE idcompra = $d->id ";
        $db->doQuery($query);
        generarDetalleServicio($db, $d, $d->id);
    } 

    // insertamos bitacora
    insertarBitacora($db, $d->id, 2, $d->idusuario, 'M', $antes);
    //Inicia inserción automática de detalle contable de la factura
    insertaDetalleContable($d, $d->id);
    //Fin de inserción automática de detalle contable de la factura
    // atarChequeAFactura($db, $d, $d->id);

    // actulizar detalle de proyecto, primero eliminando
    $query = "DELETE FROM compraproyecto WHERE idcompra = $d->id";
    $db->doQuery($query);

    generaDetalleProyecto($db, $d->id);
    print json_encode(['lastid' => $idorigen]);
});

$app->post('/d', function(){
    $d = json_decode(file_get_contents('php://input'));
    $db = new dbcpm();
    $antes = $db->getQuery("SELECT * FROM compra WHERE id = ".$d->id)[0];
    $db->doQuery("DELETE FROM detallecontable WHERE origen = 2 AND idorigen = ".$d->id);
    $db->doQuery("DELETE FROM compra WHERE id = ".$d->id);
    // insertamos bitacora
    insertarBitacora($db, $d->id, 2, $d->idusuario, 'E', $antes);
});

$app->post('/uisr', function(){
    $d = json_decode(file_get_contents('php://input'));
    $db = new dbcpm();
    $d->noformisr = $d->noformisr == '' ? 'NULL' : "'".$d->noformisr."'";
    $d->noaccisr = $d->noaccisr == '' ? 'NULL' : "'".$d->noaccisr."'";
    $d->fecpagoformisrstr = $d->fecpagoformisrstr == '' ? 'NULL' : "'".$d->fecpagoformisrstr."'";
    $d->mesisr = (int)$d->mesisr == 0 ? 'NULL' : $d->mesisr;
    $d->anioisr = (int)$d->anioisr == 0 ? 'NULL' : $d->anioisr;
    $query = "UPDATE compra SET noformisr = ".$d->noformisr.", noaccisr = ".$d->noaccisr.", fecpagoformisr = ".$d->fecpagoformisrstr.", mesisr = ".$d->mesisr.", anioisr = ".$d->anioisr." WHERE id = ".$d->id;
    $db->doQuery($query);
});

$app->get('/tranpago/:idcompra', function($idcompra){
    $db = new dbcpm();
    $query = "SELECT a.idtranban, CONCAT('(', d.abreviatura, ') ', d.descripcion) AS tipodoc, b.numero, CONCAT(c.nombre, ' (', e.simbolo, ')') AS banco, b.monto ";
    $query.= "FROM detpagocompra a INNER JOIN tranban b ON b.id = a.idtranban INNER JOIN banco c ON c.id = b.idbanco ";
    $query.= "INNER JOIN tipomovtranban d ON d.abreviatura = b.tipotrans INNER JOIN moneda e ON e.id = c.idmoneda ";
    $query.= "WHERE a.idcompra = ".$idcompra." AND a.esrecprov = 0 ";
    $query.= "UNION ALL ";
    $query.= "SELECT a.idtranban, 'Recibo' AS tipodoc, LPAD(b.id, 5, '0') AS numero, '' AS banco, c.arebajar AS monto ";
    $query.= "FROM detpagocompra a INNER JOIN reciboprov b ON b.id = a.idtranban INNER JOIN detrecprov c ON b.id = c.idrecprov ";
    $query.= "WHERE a.idcompra = $idcompra AND a.esrecprov = 1 AND c.origen = 2 AND c.idorigen = $idcompra ";
    $query.= "ORDER BY 2, 3";
    print $db->doSelectASJson($query);
});

$app->post('/lstchq', function(){
    $d = json_decode(file_get_contents('php://input'));
    $db = new dbcpm();

    $query = "SELECT a.id AS idtran, b.siglas, DATE_FORMAT(a.fecha, '%d/%m/%Y') AS fecha, a.tipotrans, a.numero, c.simbolo AS moneda, FORMAT(a.monto, 2) AS monto ";
    $query.= "FROM tranban a INNER JOIN banco b ON b.id = a.idbanco INNER JOIN moneda c ON c.id = b.idmoneda ";
    $query.= "WHERE a.tipotrans IN('C', 'B') AND a.anulado = 0 AND UPPER(a.beneficiario) NOT LIKE '%ANULAD%' AND a.concepto NOT LIKE '%ANULAD%' AND ";
    $query.= "a.idbeneficiario = $d->idproveedor AND b.idempresa = $d->idempresa AND b.idmoneda = $d->idmoneda AND ";
    $query.= "(SELECT COUNT(id) FROM periodocontable WHERE abierto = 1 AND a.fecha >= del AND a.fecha <= al) > 0 AND ";
    $query.= "a.id NOT IN(SELECT idtranban FROM doctotranban WHERE idtipodoc = 1 AND iddocto = $d->idcompra) ";
    $query.= "ORDER BY b.siglas, a.fecha, a.numero";
    print $db->doSelectASJson($query);
});

$app->post('/addtotranban', function(){
    $d = json_decode(file_get_contents('php://input'));
    $db = new dbcpm();
    $url = 'http://localhost/php/tranbanc.php/cd';
    $data = [
        'idtranban' => $d->idtranban, 'idtipodoc' => $d->idtipodoc, 'documento' => $d->documento, 'fechadocstr' => $d->fechadoc, 'monto' => $d->monto, 'serie' => $d->serie, 'iddocto' => $d->iddocto, 'fechaliquidastr' => $d->fechaliquidastr
    ];
    $db->CallJSReportAPI('POST', $url, json_encode($data));
});

$app->post('/lstcompisr', function(){
    $d = json_decode(file_get_contents('php://input'));
    $db = new dbcpm();

    $where = "";
    if($d->fdelstr != ''){ $where.= "AND a.fechafactura >= '".$d->fdelstr."' "; }
    if($d->falstr != ''){ $where.= "AND a.fechafactura <= '".$d->falstr."' "; }
    switch((int)$d->cuales){
        case 1:
            $where.= "AND LENGTH(a.noformisr) > 0 ";
            break;
        case 2:
            $where.= "AND (ISNULL(a.noformisr) OR LENGTH(a.noformisr) = 0) ";
            break;
    }

    $query = "SELECT a.id, b.nit, b.nombre AS nomproveedor, a.serie, a.documento, a.fechafactura, c.desctipocompra, a.tipocambio, f.simbolo AS moneda, g.desctipofact AS tipofactura, ";
    $query.= "a.totfact, a.isr, a.noformisr, a.noaccisr, a.fecpagoformisr, a.mesisr, a.anioisr, ROUND((a.isr * IF(a.idmoneda != 1, a.tipocambio, 1)), 2) AS isrlocal, ";
    $query.= "ROUND(a.totfact * IF(a.idmoneda != 1, a.tipocambio, 1), 2) AS totfactlocal, ROUND(a.subtotal * IF(a.idmoneda != 1, a.tipocambio, 1), 2) AS montobase, ROUND(a.iva * IF(a.idmoneda != 1, a.tipocambio, 1), 2) AS iva ";
    $query.= "FROM compra a INNER JOIN proveedor b ON b.id = a.idproveedor INNER JOIN tipocompra c ON c.id = a.idtipocompra INNER JOIN empresa d ON d.id = a.idempresa INNER JOIN moneda f ON f.id = a.idmoneda ";
    $query.= "INNER JOIN tipofactura g ON g.id = a.idtipofactura ";
    $query.= "WHERE a.idempresa = ".$d->idempresa." AND a.idreembolso = 0 AND a.isr > 0 ";
    $query.= $where;
    $query.= "UNION ";
    $query.= "SELECT a.id, a.nit, a.proveedor, a.serie, a.documento, a.fechafactura, c.desctipocompra, a.tipocambio, f.simbolo AS moneda, g.desctipofact AS tipofactura, ";
    $query.= "a.totfact, a.isr, a.noformisr, a.noaccisr, a.fecpagoformisr, a.mesisr, a.anioisr, ROUND((a.isr * IF(a.idmoneda != 1, a.tipocambio, 1)), 2) AS isrlocal, ";
    $query.= "ROUND(a.totfact * IF(a.idmoneda != 1, a.tipocambio, 1), 2) AS totfactlocal, ROUND(a.subtotal * IF(a.idmoneda != 1, a.tipocambio, 1), 2) AS montobase, ROUND(a.iva * IF(a.idmoneda != 1, a.tipocambio, 1), 2) AS iva ";
    $query.= "FROM compra a INNER JOIN tipocompra c ON c.id = a.idtipocompra INNER JOIN empresa d ON d.id = a.idempresa INNER JOIN moneda f ON f.id = a.idmoneda INNER JOIN tipofactura g ON g.id = a.idtipofactura ";
    $query.= "WHERE a.idempresa = ".$d->idempresa." AND a.idreembolso > 0 AND a.isr > 0 ";
    $query.= $where;
    $query.= "ORDER BY 13, 3, 6";
    print $db->doSelectASJson($query);
});

$app->get('/getcompisr/:idcomp', function($idcomp){
    $db = new dbcpm();
    $query = "SELECT a.id, b.nit, b.nombre AS nomproveedor, a.serie, a.documento, a.fechafactura, c.desctipocompra, a.tipocambio, f.simbolo AS moneda, g.desctipofact AS tipofactura, ";
    $query.= "a.totfact, a.isr, a.noformisr, a.noaccisr, a.fecpagoformisr, a.mesisr, a.anioisr, ROUND((a.isr * IF(a.idmoneda != 1, a.tipocambio, 1)), 2) AS isrlocal ";
    $query.= "FROM compra a INNER JOIN proveedor b ON b.id = a.idproveedor INNER JOIN tipocompra c ON c.id = a.idtipocompra INNER JOIN empresa d ON d.id = a.idempresa INNER JOIN moneda f ON f.id = a.idmoneda ";
    $query.= "INNER JOIN tipofactura g ON g.id = a.idtipofactura ";
    $query.= "WHERE a.id = ".$idcomp." AND a.idreembolso = 0 AND a.isr > 0 ";
    $query.= "UNION ";
    $query.= "SELECT a.id, a.nit, a.proveedor, a.serie, a.documento, a.fechafactura, c.desctipocompra, a.tipocambio, f.simbolo AS moneda, g.desctipofact AS tipofactura, ";
    $query.= "a.totfact, a.isr, a.noformisr, a.noaccisr, a.fecpagoformisr, a.mesisr, a.anioisr, ROUND((a.isr * IF(a.idmoneda != 1, a.tipocambio, 1)), 2) AS isrlocal ";
    $query.= "FROM compra a INNER JOIN tipocompra c ON c.id = a.idtipocompra INNER JOIN empresa d ON d.id = a.idempresa INNER JOIN moneda f ON f.id = a.idmoneda INNER JOIN tipofactura g ON g.id = a.idtipofactura ";
    $query.= "WHERE a.id = ".$idcomp." AND a.idreembolso > 0 AND a.isr > 0 ";
    $query.= "ORDER BY 13, 3, 6";
    print $db->doSelectASJson($query);
});

$app->post('/rptcompisr', function(){
    $d = json_decode(file_get_contents('php://input'));
    $db = new dbcpm();

    $info = new stdclass();

    //var_dump($d);

    $query = "SELECT TRIM(nomempresa) AS empresa, abreviatura AS abreviaempre, DATE_FORMAT('$d->fdelstr', '%d/%m/%Y') AS fdel, DATE_FORMAT('$d->falstr', '%d/%m/%Y') AS fal, ";
    $query.= "DATE_FORMAT(NOW(), '%d/%m/%Y') AS hoy, 0.00 AS totisr, 0.00 AS totfact, 0.00 AS totiva, 0.00 AS totbase, FORMAT($d->isrempleados, 2) AS isrempleados, 0.00 AS isrpagar, ";
    $query.= "FORMAT($d->isrcapital, 2) AS isrcapital ";
    $query.= "FROM empresa WHERE id = $d->idempresa";
    //print $query;
    $info->general = $db->getQuery($query)[0];

    $where = "";
    if($d->fdelstr != ''){ $where.= "AND a.fechafactura >= '".$d->fdelstr."' "; }
    if($d->falstr != ''){ $where.= "AND a.fechafactura <= '".$d->falstr."' "; }
    switch((int)$d->cuales){
        case 1:
            $where.= "AND LENGTH(a.noformisr) > 0 ";
            break;
        case 2:
            $where.= "AND (ISNULL(a.noformisr) OR LENGTH(a.noformisr) = 0) ";
            break;
    }

    $query = "SELECT a.id, b.nit, b.nombre AS nomproveedor, a.serie, a.documento, DATE_FORMAT(a.fechafactura, '%d/%m/%Y') AS fechafactura, c.desctipocompra, a.tipocambio, f.simbolo AS moneda, g.desctipofact AS tipofactura, ";
    $query.= "a.totfact, FORMAT(a.isr, 2) AS isr, a.noformisr, a.noaccisr, a.fecpagoformisr, a.mesisr, a.anioisr, FORMAT(ROUND((a.isr * IF(a.idmoneda != 1, a.tipocambio, 1)), 2), 2) AS isrlocal, ";
    $query.= "FORMAT(ROUND(a.totfact * IF(a.idmoneda != 1, a.tipocambio, 1), 2), 2) AS totfactlocal, FORMAT(ROUND(a.subtotal * IF(a.idmoneda != 1, a.tipocambio, 1), 2), 2) AS montobase, ";
    $query.= "FORMAT(ROUND(a.iva * IF(a.idmoneda != 1, a.tipocambio, 1), 2), 2) AS iva ";
    $query.= "FROM compra a INNER JOIN proveedor b ON b.id = a.idproveedor INNER JOIN tipocompra c ON c.id = a.idtipocompra INNER JOIN empresa d ON d.id = a.idempresa INNER JOIN moneda f ON f.id = a.idmoneda ";
    $query.= "INNER JOIN tipofactura g ON g.id = a.idtipofactura ";
    $query.= "WHERE a.idempresa = ".$d->idempresa." AND a.idreembolso = 0 AND a.isr > 0 ";
    $query.= $where;
    $query.= "UNION ";
    $query.= "SELECT a.id, a.nit, a.proveedor, a.serie, a.documento, DATE_FORMAT(a.fechafactura, '%d/%m/%Y') AS fechafactura, c.desctipocompra, a.tipocambio, f.simbolo AS moneda, g.desctipofact AS tipofactura, ";
    $query.= "a.totfact, FORMAT(a.isr, 2) AS isr, a.noformisr, a.noaccisr, a.fecpagoformisr, a.mesisr, a.anioisr, FORMAT(ROUND((a.isr * IF(a.idmoneda != 1, a.tipocambio, 1)), 2), 2) AS isrlocal, ";
    $query.= "FORMAT(ROUND(a.totfact * IF(a.idmoneda != 1, a.tipocambio, 1), 2), 2) AS totfactlocal, FORMAT(ROUND(a.subtotal * IF(a.idmoneda != 1, a.tipocambio, 1), 2), 2) AS montobase, ";
    $query.= "FORMAT(ROUND(a.iva * IF(a.idmoneda != 1, a.tipocambio, 1), 2), 2) AS iva ";
    $query.= "FROM compra a INNER JOIN tipocompra c ON c.id = a.idtipocompra INNER JOIN empresa d ON d.id = a.idempresa INNER JOIN moneda f ON f.id = a.idmoneda INNER JOIN tipofactura g ON g.id = a.idtipofactura ";
    $query.= "WHERE a.idempresa = ".$d->idempresa." AND a.idreembolso > 0 AND a.isr > 0 ";
    $query.= $where;
    $query.= "ORDER BY 13, 3, 6";
    $info->facturas = $db->getQuery($query);

    // Agregar correlativo a cada línea comenzando en 1
    if(is_array($info->facturas)){
        for($i = 0; $i < count($info->facturas); $i++){
            $info->facturas[$i]->correlativo = $i + 1;
        }
    }

    $query = "SELECT SUM(isrlocal) AS totisrlocal, FORMAT(SUM(totfactlocal), 2) AS totfactlocal, FORMAT(SUM(montobase), 2) AS montobase, ";
    $query.= "FORMAT(SUM(totiva), 2) AS totiva ";
    $query.= "FROM (SELECT ROUND(SUM(a.isr * IF(a.idmoneda != 1, a.tipocambio, 1)), 2) AS isrlocal, ";
    $query.= "ROUND(SUM(a.totfact * IF(a.idmoneda != 1, IF(a.idmoneda != 1, a.tipocambio, 1), 1)), 2) AS totfactlocal, ROUND(SUM(a.subtotal * IF(a.idmoneda != 1, a.tipocambio, 1)), 2) AS montobase, ROUND(SUM(a.iva * IF(a.idmoneda != 1, a.tipocambio, 1)), 2) AS totiva ";
    $query.= "FROM compra a INNER JOIN proveedor b ON b.id = a.idproveedor INNER JOIN tipocompra c ON c.id = a.idtipocompra INNER JOIN empresa d ON d.id = a.idempresa INNER JOIN moneda f ON f.id = a.idmoneda ";
    $query.= "INNER JOIN tipofactura g ON g.id = a.idtipofactura ";
    $query.= "WHERE a.idempresa = ".$d->idempresa." AND a.idreembolso = 0 AND a.isr > 0 ";
    $query.= $where;
    $query.= "UNION ";
    $query.= "SELECT ROUND(SUM(a.isr * IF(a.idmoneda != 1, a.tipocambio, 1)), 2) AS isrlocal, ";
    $query.= "ROUND(SUM(a.totfact * IF(a.idmoneda != 1, a.tipocambio, 1)), 2) AS totfactlocal, ROUND(SUM(a.subtotal * IF(a.idmoneda != 1, a.tipocambio, 1)), 2) AS montobase, ROUND(SUM(a.iva * IF(a.idmoneda != 1, a.tipocambio, 1)), 2) AS totiva ";
    $query.= "FROM compra a INNER JOIN tipocompra c ON c.id = a.idtipocompra INNER JOIN empresa d ON d.id = a.idempresa INNER JOIN moneda f ON f.id = a.idmoneda INNER JOIN tipofactura g ON g.id = a.idtipofactura ";
    $query.= "WHERE a.idempresa = ".$d->idempresa." AND a.idreembolso > 0 AND a.isr > 0 ";
    $query.= $where;
    $query.= ") a";
    $totales = $db->getQuery($query)[0];

    $info->general->isrpagar = number_format((float)$totales->totisrlocal + (float)$d->isrempleados + (float)$d->isrcapital, 2);
    $info->general->totisr = number_format((float)$totales->totisrlocal, 2);
    $info->general->totfact = $totales->totfactlocal;
    $info->general->totbase = $totales->montobase;
    $info->general->totiva = $totales->totiva;

    print json_encode($info);
});

function getCompraDetalle($compra)
{
    $db = new dbcpm();
    $query = "SELECT a.id, a.idempresa, d.nomempresa, a.idproveedor, b.nombre AS nomproveedor, a.serie, a.documento, a.fechaingreso, ";
    $query.= "a.mesiva, a.fechafactura, a.idtipocompra, c.desctipocompra, a.conceptomayor, a.creditofiscal, a.extraordinario, a.fechapago, ";
    $query.= "a.ordentrabajo, a.totfact, a.noafecto, a.subtotal, a.iva, a.idmoneda, a.tipocambio, f.simbolo AS moneda, ";
    $query.= "a.idtipofactura, g.desctipofact AS tipofactura, a.isr, a.idtipocombustible, h.descripcion AS tipocombustible, a.galones, a.idp, ";
    $query.= "a.noformisr, a.noaccisr, a.fecpagoformisr, a.mesisr, a.anioisr, g.siglas, a.idproyecto, i.nomproyecto ";
    $query.= "FROM compra a INNER JOIN proveedor b ON b.id = a.idproveedor INNER JOIN tipocompra c ON c.id = a.idtipocompra ";
    $query.= "INNER JOIN empresa d ON d.id = a.idempresa LEFT JOIN moneda f ON f.id = a.idmoneda LEFT JOIN tipofactura g ON g.id = a.idtipofactura ";
    $query.= "LEFT JOIN tipocombustible h ON h.id = a.idtipocombustible ";
    $query.= "LEFT JOIN proyecto i ON i.id = a.idproyecto ";
    $query.= "WHERE a.id = {$compra}";
    
    $infocompra = $db->getQuery($query)[0];
    
    $query = "SELECT a.id, a.origen, a.idorigen, a.idcuenta, CONCAT('(', b.codigo, ') ', b.nombrecta) AS desccuentacont, ";
    $query.= "a.debe, a.haber, a.conceptomayor ";
    $query.= "FROM detallecontable a INNER JOIN cuentac b ON b.id = a.idcuenta ";
    $query.= "WHERE a.origen = 2 AND a.idorigen = {$compra} ";
    $query.= "ORDER BY a.debe DESC, a.haber, b.codigo";
    $infocompra->detalle = $db->getQuery($query);

    return ["compra" => $infocompra];
}

$app->post('/rptcompra', function(){
	
	$d = json_decode(file_get_contents('php://input'));
	
    print json_encode(getCompraDetalle($d->idcompra));
});

//API para detalle de proyectos que son afectados en las compras
$app->get('/lstproycompra/:idcompra', function($idcompra){
    $db = new dbcpm();
    $query = "SELECT a.id, a.idcompra, a.idproyecto, b.nomproyecto, a.idcuentac, c.codigo, c.nombrecta, a.monto, a.idunidad, d.nombre AS unidad ";
    $query.= "FROM compraproyecto a INNER JOIN proyecto b ON b.id = a.idproyecto INNER JOIN cuentac c ON c.id = a.idcuentac ";
    $query.= "LEFT JOIN unidad d ON d.id = a.idunidad ";
    $query.= "WHERE a.idcompra = $idcompra ";
    $query.= "ORDER BY b.nomproyecto, d.nombre, c.nombrecta";
    print $db->doSelectASJson($query);
});

$app->get('/getproycompra/:idproycompra', function($idproycompra){
    $db = new dbcpm();
    $query = "SELECT a.id, a.idcompra, a.idproyecto, b.nomproyecto, a.idcuentac, c.codigo, c.nombrecta, a.monto, a.idunidad, d.nombre AS unidad ";
    $query.= "FROM compraproyecto a INNER JOIN proyecto b ON b.id = a.idproyecto INNER JOIN cuentac c ON c.id = a.idcuentac ";
    $query.= "LEFT JOIN unidad d ON d.id = a.idunidad ";
    $query.= "WHERE a.id = $idproycompra";
    print $db->doSelectASJson($query);
});

$app->post('/cd', function(){
    $d = json_decode(file_get_contents('php://input'));
    $db = new dbcpm();

    if(!isset($d->idunidad)){ $d->idunidad = 0; }

    $query = "INSERT INTO compraproyecto(idcompra, idproyecto, idcuentac, monto, idunidad) VALUES(";
    $query.= "$d->idcompra, $d->idproyecto, $d->idcuentac, $d->monto, $d->idunidad";
    $query.= ")";
    $db->doQuery($query);
    print json_encode(['lastid' => $db->getLastId()]);
});

$app->post('/ud', function(){
    $d = json_decode(file_get_contents('php://input'));
    $db = new dbcpm();

    if(!isset($d->idunidad)){ $d->idunidad = 0; }

    $query = "UPDATE compraproyecto SET ";
    $query.= "idproyecto = $d->idproyecto, idcuentac = $d->idcuentac, monto = $d->monto, idunidad = $d->idunidad ";
    $query.= "WHERE id = $d->id";
    $db->doQuery($query);
});

$app->post('/dd', function(){
    $d = json_decode(file_get_contents('php://input'));
    $db = new dbcpm();
    $query = "DELETE FROM compraproyecto WHERE id = $d->id";
    $db->doQuery($query);
});

$app->get('/fillproycomp', function(){
    $db = new dbcpm();

    $query = "SELECT a.id, a.idproyecto FROM compra a WHERE a.idproyecto > 0";
    $compras = $db->getQuery($query);
    $cntCompras = count($compras);
    for($i = 0; $i < $cntCompras; $i++){
        $compra = $compras[$i];
        $query = "SELECT a.idcuenta, b.nombrecta, b.codigo, a.debe, a.haber ";
        $query.= "FROM detallecontable a INNER JOIN cuentac b ON b.id = a.idcuenta ";
        $query.= "WHERE a.origen = 2 AND a.idorigen = $compra->id AND b.codigo LIKE '5%'";
        $gastos = $db->getQuery($query);
        $cntGastos = count($gastos);
        for($j = 0; $j < $cntGastos; $j++){
            $gasto = $gastos[$j];
            $monto = $gasto->debe;
            if((float)$monto == 0){
                $monto = $gasto->haber;
            }

            $query = "INSERT INTO compraproyecto(idcompra, idproyecto, idcuentac, monto) VALUES(";
            $query.= "$compra->id, $compra->idproyecto, $gasto->idcuenta, $monto";
            $query.= ")";
            $db->doQuery($query);
        }
    }
    print json_encode(['mensaje' => 'Proceso terminado...']);
});

$app->get('/comprobante/:id', function($id) use ($app) {
    require_once 'ayuda.php';

    $app->response->headers->set('Content-Type', 'text/html');
    $app->render("compra/comprobante.php", getCompraDetalle($id));
});

$app->get('/selots/:idproveedor/:idempresa', function($idproveedor, $idempresa){
    $db = new dbcpm();
    $query = "SELECT a.id, CONCAT(a.idpresupuesto, '-', a.correlativo) AS ot, b.idproyecto, a.idmoneda, a.notas
            FROM detpresupuesto a 
            INNER JOIN presupuesto b ON b.id = a.idpresupuesto 
            WHERE a.idestatuspresupuesto = 3 AND a.idproveedor = $idproveedor AND b.idempresa = $idempresa ";
    print $db->doSelectASJson($query);
});

$app->get('/montoots/:idot', function($idot){
    $db = new dbcpm();
    $query = "SELECT ROUND(IFNULL(IF(a.id = e.iddetpresupuesto, 
    IF(c.eslocal = 1 AND d.eslocal = 1, (((e.monto + a.monto) * 0.10) + a.monto + e.monto) - SUM(b.totfact), 
    IF(c.eslocal = 1 AND d.eslocal = 2, (((e.monto + a.monto) * 0.10) + a.monto + e.monto) - SUM(b.totfact) * b.tipocambio, 
    IF(c.eslocal = 2 AND d.eslocal = 1, ((((e.monto + a.monto) * a.tipocambio) * 0.10) + a.monto * a.tipocambio) - SUM(b.totfact), 
    IF(c.eslocal = 2 AND d.eslocal = 2, ((((e.monto + a.monto) * a.tipocambio) * 0.10) + a.monto * a.tipocambio) - SUM(b.totfact) * b.tipocambio, 0)))), 
    IF(c.eslocal = 1 AND d.eslocal = 1, ((a.monto * 0.10) + a.monto) - SUM(b.totfact), 
    IF(c.eslocal = 1 AND d.eslocal = 2, ((a.monto * 0.10) + a.monto) - SUM(b.totfact) * b.tipocambio, 
    IF(c.eslocal = 2 AND d.eslocal = 1, (((a.monto * a.tipocambio) * 0.10) + a.monto * a.tipocambio) - SUM(b.totfact), 
    IF(c.eslocal = 2 AND d.eslocal = 2, (((a.monto * a.tipocambio) * 0.10) + a.monto * a.tipocambio) - SUM(b.totfact) * b.tipocambio, 0))))), (a.monto * 0.10) + a.monto), 2) AS monto
    FROM detpresupuesto a 
    INNER JOIN compra b ON a.id = b.ordentrabajo
    INNER JOIN moneda c ON c.id = a.idmoneda
    INNER JOIN moneda d ON d.id = a.idmoneda
    LEFT JOIN ampliapresupuesto e ON a.id = e.iddetpresupuesto
    WHERE a.id = $idot ";  

    $monto = $db->getOneField($query);
    
    print json_encode(['monto' => $monto ? $monto : 0.00 ]);
});

// $app->get('/selcheques/:idot', function($idot){
$app->get('/selcheques/:idproveedor', function($idproveedor){
    $db = new dbcpm();

    $query = "SELECT a.id, b.idmoneda, a.numero, FORMAT(IF(a.isr > 0.00, a.monto + a.isr, a.monto), 2) AS monto, ROUND(a.tipocambio, 5) AS tipocambio, a.concepto, a.tipotrans AS tipo, b.nombre AS banco, c.simbolo AS moneda, a.isr
            FROM tranban a
            INNER JOIN banco b ON b.id = a.idbanco 
            INNER JOIN moneda c ON  c.id = b.idmoneda
            WHERE a.idbeneficiario = $idproveedor AND a.origenbene = 1
            AND a.anticipo = 1 AND a.idfact IS NULL AND a.idreembolso IS NULL AND a.id NOT IN (SELECT idtranban FROM detpagocompra) AND (a.iddocliquida = 0 OR a.iddocliquida IS NULL) AND a.anulado = 0 AND a.beneficiario NOT LIKE '%ANULADO%'";
            // a.iddetpresup = $idot 
    print $db->doSelectASJson($query);
});

$app->get('/selfacturas/:idproveedor/:idempresa', function($idproveedor, $idempresa){
    $db =new dbcpm();

    $query = "SELECT 
                a.id,
                CONCAT(a.serie, '-', a.documento) AS factura,
                DATE_FORMAT(a.fechafactura, '%d/%m/%Y') AS fecha,
                FORMAT(a.totfact, 2) AS monto,
                b.simbolo AS moneda,
                FORMAT(a.totfact - IFNULL(c.monto, 0.00) - IFNULL(d.monto, 0.00) - IFNULL(a.isr, 0.00) - IFNULL(a.retiva, 0.00),
                    2) AS saldo,
                a.idmoneda,
                a.idproyecto,
                a.tipocambio,
                a.ordentrabajo
            FROM
                compra a
                    INNER JOIN
                moneda b ON a.idmoneda = b.id
                    LEFT JOIN
                (SELECT 
                idcompra, SUM(monto) AS monto
            FROM
                    detpagocompra
                GROUP BY idcompra) c ON c.idcompra = a.id
                    LEFT JOIN
                (SELECT 
                    idcompra, SUM(monto) AS monto
            FROM
                    detnotacompra
                GROUP BY idcompra) d ON d.idcompra = a.id
            WHERE
                idtipofactura < 9 AND alcontado = 0
                    AND a.idempresa = $idempresa
                    AND a.idproveedor = $idproveedor
                    AND ((IFNULL(a.totfact, 0.00) - IFNULL(c.monto, 0.00) - IFNULL(d.monto, 0.00) - IFNULL(a.isr, 0.00) - IFNULL(a.retiva, 0.00)) > 0)
                    AND a.fechafactura >= 20210101
            ORDER BY a.fechafactura DESC ";
    print $db->doSelectASJson($query);    
});

function generarDetalleNota ($db, $d, $lastid) {
    $query = "INSERT INTO detnotacompra(idcompra, idnota, monto) VALUES ($d->iddocliquida, $lastid, $d->totfact)"; 
    $db->doQuery($query);
};

$app->get('/docliquida/:idnota', function($idnota){
    $db =new dbcpm();
    $query = "SELECT 
                a.idcompra,
                a.idnota,
                CONCAT(b.serie, '-', b.documento) AS factura,
                ROUND(a.monto, 2) AS monto,
                c.simbolo AS moneda
            FROM
                detnotacompra a
                    INNER JOIN
                compra b ON a.idcompra = b.id
                    INNER JOIN
                moneda c ON b.idmoneda = c.id
            WHERE
                a.idnota = $idnota ";
    print $db->doSelectASJson($query); 
});

function generarDetalleServicio ($db, $d, $lastid) {

    $unitario = ROUND(($d->totfact - $d->iva - $d->noafecto) / ($d->lecturafin - $d->lecturaini));

    $query = "INSERT INTO compserv(idservicio, lecturaini, lecturafin, preciouni, idcompra, fechafin, fechaini, fechaven) VALUES 
    ($d->idservicio, $d->lecturaini, $d->lecturafin, $unitario, $lastid, '$d->ffin', '$d->fini', '$d->fven')"; 
    $db->doQuery($query);
};

// formulario retencion de iva
$app->post('/civa', function() {
    $d = json_decode(file_get_contents('php://input'));
    $db = new dbcpm();

    $query = "INSERT INTO formiva (idcompra, noform, noacceso, fecha, mes, anio) VALUES ($d->idcompraiva, '$d->noformiva', '$d->noaccesoiva', 
    '$d->fechastriva', $d->formmesiva, $d->anioiva)";
    $db->doQuery($query);
});

$app->post('/uiva', function() {
    $d = json_decode(file_get_contents('php://input'));
    $db = new dbcpm();

    $query = "UPDATE formiva SET noform = '$d->noformiva', noacceso = '$d->noaccesoiva', fecha = '$d->fechastriva', 
    mes = $d->formmesiva, anio = $d->anioiva WHERE idformiva = $d->idformiva";
    $db->doQuery($query);
});

$app->get('/compiva/:fdel/:fal/:cuales/:idempresa', function($fdel, $fal, $cuales, $idempresa) {
    $db = new dbcpm();

    $query = "SELECT 
                a.fechaingreso,
                a.id,
                a.fechafactura AS fecha,
                a.documento AS numero,
                b.nit,
                SUBSTRING(b.nombre, 1, 35) AS proveedor,
                IF(a.idmoneda = 1, a.subtotal, a.subtotal * a.tipocambio) AS subtotal,
                IF(a.idmoneda = 1, a.iva, a.iva * a.tipocambio) AS iva,
                IF(a.idmoneda = 1, a.totfact, a.totfact * a.tipocambio) AS total,
                IF(a.idmoneda = 1, a.retiva, a.retiva * a.tipocambio) AS retiva,
                IFNULL(c.noform, '') AS form,
                'Q' AS moneda,
                c.noacceso, 
                c.fecha AS fform, 
                c.mes, 
                c.anio
            FROM
                compra a
                    INNER JOIN
                proveedor b ON a.idproveedor = b.id
                    LEFT JOIN
                formiva c ON c.idcompra = a.id
                    INNER JOIN
                moneda d ON a.idmoneda = d.id
                    -- LEFT JOIN 
                -- (SELECT idcompra, SUM(monto) AS monto FROM detnotacompra GROUP BY idcompra) e ON e.idcompra = a.id
            WHERE
                a.fechafactura >= '$fdel'
                    AND a.fechafactura <= '$fal'
                    AND a.idreembolso = 0
                    AND a.retiva > 0 
                    AND a.idempresa = $idempresa 
                    AND a.idtipofactura < 9 ";
    $query.= $cuales == 0 ? 'UNION ALL' : ($cuales == 1 ? 'AND c.idformiva > 0 UNION ALL' : 'AND c.idformiva IS NULL UNION ALL');
    $query.= "  SELECT
                a.fechaingreso, 
                a.id,
                a.fechafactura AS fecha,
                a.documento AS numero,
                b.nit,
                SUBSTRING(b.nombre, 1, 35) AS proveedor,
                IF(a.idmoneda = 1, a.subtotal, a.subtotal * a.tipocambio) AS subtotal,
                IF(a.idmoneda = 1, a.iva, a.iva * a.tipocambio) AS iva,
                IF(a.idmoneda = 1, a.totfact, a.totfact * a.tipocambio) AS total,
                IF(a.idmoneda = 1, a.retiva, a.retiva * a.tipocambio) AS retiva,
                IFNULL(c.noform, '') AS form,
                'Q' AS moneda,
                c.noacceso, 
                c.fecha AS fform, 
                c.mes, 
                c.anio
            FROM
                compra a
                    INNER JOIN
                proveedor b ON a.idproveedor = b.id
                    LEFT JOIN
                formiva c ON c.idcompra = a.id
                    INNER JOIN
                moneda d ON a.idmoneda = d.id
            WHERE
                a.fechafactura >= '$fdel'
                    AND a.fechafactura <= '$fal'
                    AND a.idreembolso > 0
                    AND a.retiva > 0 
                    AND a.idempresa = $idempresa 
                    AND a.idtipofactura < 9 ";
    $query.= $cuales == 0 ? 'ORDER BY 1, 6 ' : ($cuales == 1 ? 'AND c.idformiva > 0 ORDER BY 2' : 'AND c.idformiva IS NULL ORDER BY 2');
    print $db->doSelectASJson($query);
});

$app->post('/rptiva', function() {
    $db = new dbcpm();
    $d = json_decode(file_get_contents('php://input'));

    // meses
    $mesdel = date("m", strtotime($d->fdelstr));
    $mesal = date("m", strtotime($d->falstr));

    // anios
    $aniodel = ' '.date("Y", strtotime($d->fdelstr));
    $anioal = ' '.date("Y", strtotime($d->falstr));

    // dias
    $diadel = date("d", strtotime($d->fdelstr)).' ';
    $dial = date("d", strtotime($d->falstr)).' ';

    // array de nombre de meses
    $meses = array("Enero","Febrero","Marzo","Abril","Mayo","Junio","Julio","Agosto","Septiembre","Octubre","Noviembre","Diciembre");

    // validar si solo estan obteniendo un anio
    if ($aniodel == $anioal) {
        $aniodel = '';
    }

    // clase para fechas
    $letra = new stdClass();

    $letra->estampa = new DateTime();
    $letra->estampa = $letra->estampa->format('d-m-Y');

    $letra->del = $diadel.strtoupper($meses[$mesdel-1]).$aniodel;

    // validar si solo estan obteniendo un mes
    if ($diadel != $dial || $mesal != $mesdel) {
        $letra->al = 'a '.$dial.strtoupper($meses[$mesal-1]).$anioal;
    } else {
        $letra->al = $anioal;
    }
    $letra->empresa = $db->getOneField("SELECT nomempresa FROM empresa WHERE id = $d->idempresa");

    $query = "SELECT 
                a.fechaingreso,
                a.id,
                DATE_FORMAT(a.fechafactura, '%d/%m/%Y') AS fecha,
                a.documento AS numero,
                a.serie,
                b.nit,
                b.nombre AS proveedor,
                IF(a.idmoneda = 1, a.subtotal, a.subtotal * a.tipocambio) AS subtotal,
                IF(a.idmoneda = 1, a.iva, a.iva * a.tipocambio) AS iva,
                IF(a.idmoneda = 1, a.totfact, a.totfact * a.tipocambio) AS total,
                IF(a.idmoneda = 1, a.retiva, a.retiva * a.tipocambio) AS retiva,
                IFNULL(c.noform, '') AS form,
                'Q' AS moneda,
                c.noacceso, 
                c.fecha AS fform, 
                c.mes, 
                c.anio
            FROM
                compra a
                    INNER JOIN
                proveedor b ON a.idproveedor = b.id
                    LEFT JOIN
                formiva c ON c.idcompra = a.id
                    INNER JOIN
                moneda d ON a.idmoneda = d.id
            WHERE
                a.fechafactura >= '$d->fdelstr'
                    AND a.fechafactura <= '$d->falstr'
                    AND a.idreembolso = 0
                    AND a.retiva > 0 
                    AND a.idempresa = $d->idempresa 
                    AND a.idtipofactura < 9 ";
    $query.= $d->cuales == 0 ? 'UNION ALL' : ($d->cuales == 1 ? 'AND c.idformiva > 0 UNION ALL' : 'AND c.idformiva IS NULL UNION ALL');
    $query.= "  SELECT
                a.fechaingreso, 
                a.id,
                DATE_FORMAT(a.fechafactura, '%d/%m/%Y') AS fecha,
                a.documento AS numero,
                a.serie,
                b.nit,
                b.nombre AS proveedor,
                IF(a.idmoneda = 1, a.subtotal, a.subtotal * a.tipocambio) AS subtotal,
                IF(a.idmoneda = 1, a.iva, a.iva * a.tipocambio) AS iva,
                IF(a.idmoneda = 1, a.totfact, a.totfact * a.tipocambio) AS total,
                IF(a.idmoneda = 1, a.retiva, a.retiva * a.tipocambio) AS retiva,
                IFNULL(c.noform, '') AS form,
                'Q' AS moneda,
                c.noacceso, 
                c.fecha AS fform, 
                c.mes, 
                c.anio
            FROM
                compra a
                    INNER JOIN
                proveedor b ON a.idproveedor = b.id
                    LEFT JOIN
                formiva c ON c.idcompra = a.id
                    INNER JOIN
                moneda d ON a.idmoneda = d.id
            WHERE
                a.fechafactura >= '$d->fdelstr'
                    AND a.fechafactura <= '$d->falstr'
                    AND a.idreembolso > 0
                    AND a.retiva > 0 
                    AND a.idempresa = $d->idempresa 
                    AND a.idtipofactura < 9 ";
    $query.= $d->cuales == 0 ? 'ORDER BY 1, 7' : ($d->cuales == 1 ? 'AND c.idformiva > 0 ORDER BY 2' : 'AND c.idformiva IS NULL ORDER BY 2');
    $compra = $db->getQuery($query);

    // Agregar correlativo a cada línea comenzando en 1
    if (is_array($compra)) {
        for ($i = 0; $i < count($compra); $i++) {
            $compra[$i]->correlativo = $i + 1;
        }
    }

    print json_encode([ 'encabezado' => $letra, 'cuerpo' => $compra ]);
});

$app->get('/uisr/:idcompra/:monto/:idempresa/:suma/:tc', function ($idcompra, $monto, $idempresa, $suma, $tc) {
    $db = new dbcpm();

    $ctaisr = (int)$db->getOneField("SELECT idcuentac FROM detcontempresa WHERE idempresa = $idempresa AND idtipoconfig = 8");
    $ctaprov = (int)$db->getOneField("SELECT idcuentac FROM detcontempresa WHERE idempresa = $idempresa AND idtipoconfig = 3");

    if ($suma) {
        $monto_prov = $db->getOneField("SELECT ROUND(haber + 0.01 * $tc, 2) FROM detallecontable WHERE idorigen = $idcompra AND origen = 2 AND idcuenta = $ctaprov");
    } else {
        $monto_prov = $db->getOneField("SELECT ROUND(haber - 0.01 * $tc, 2) FROM detallecontable WHERE idorigen = $idcompra AND origen = 2 AND idcuenta = $ctaprov");
    }

    $db->doQuery("UPDATE compra SET isr = $monto WHERE id = $idcompra");
    $db->doQuery("UPDATE detallecontable SET haber = $monto * $tc WHERE idorigen = $idcompra AND origen = 2 AND idcuenta = $ctaisr");
    $db->doQuery("UPDATE detallecontable SET haber = $monto_prov WHERE idorigen = $idcompra AND origen = 2 AND idcuenta = $ctaprov");

    print json_encode(['tipo' => 'success', 'mensaje' => 'Se ha modificado correctamente.']);;
});

$app->get('/uriva/:idcompra/:monto/:idempresa/:suma/:tc', function ($idcompra, $monto, $idempresa, $suma, $tc) {
    $db = new dbcpm();

    $ctaiva = (int)$db->getOneField("SELECT idcuentac FROM detcontempresa WHERE idempresa = $idempresa AND idtipoconfig = 28");
    $ctaprov = (int)$db->getOneField("SELECT idcuentac FROM detcontempresa WHERE idempresa = $idempresa AND idtipoconfig = 3");

    if ($suma) {
        $monto_prov = $db->getOneField("SELECT ROUND(haber + 0.01 * $tc, 2) FROM detallecontable WHERE idorigen = $idcompra AND origen = 2 AND idcuenta = $ctaprov");
    } else {
        $monto_prov = $db->getOneField("SELECT ROUND(haber - 0.01 * $tc, 2) FROM detallecontable WHERE idorigen = $idcompra AND origen = 2 AND idcuenta = $ctaprov");
    }

    $db->doQuery("UPDATE compra SET retiva = $monto WHERE id = $idcompra");
    $db->doQuery("UPDATE detallecontable SET haber = $monto * $tc WHERE idorigen = $idcompra AND origen = 2 AND idcuenta = $ctaiva");
    $db->doQuery("UPDATE detallecontable SET haber = $monto_prov WHERE idorigen = $idcompra AND origen = 2 AND idcuenta = $ctaprov");

    print json_encode(['tipo' => 'success', 'mensaje' => 'Se ha modificado correctamente.']);
});

function compraDesdeXmlFel($xml, $idempresa, $usuario)
{
    $documento = new DOMDocument();
    $libxmlAnterior = libxml_use_internal_errors(true);
    $xmlValido = $documento->loadXML($xml, LIBXML_NONET);
    $erroresXml = libxml_get_errors();
    libxml_clear_errors();
    libxml_use_internal_errors($libxmlAnterior);

    if (!$xmlValido || count($erroresXml) > 0) {
        return ['exito' => false, 'mensaje' => 'El archivo no contiene un XML válido.'];
    }

    $xpath = new DOMXPath($documento);
    $buscar = function ($consulta) use ($xpath) {
        $nodos = $xpath->query($consulta);
        return $nodos && $nodos->length > 0 ? $nodos->item(0) : null;
    };

    $datosGenerales = $buscar('//*[local-name()="DatosGenerales"]');
    $emisor = $buscar('//*[local-name()="Emisor"]');
    $autorizacion = $buscar('//*[local-name()="NumeroAutorizacion"]');
    $granTotal = $buscar('//*[local-name()="Totales"]/*[local-name()="GranTotal"]');

    if (!$datosGenerales || !$emisor || !$autorizacion || !$granTotal) {
        return ['exito' => false, 'mensaje' => 'El XML no contiene los datos de una factura FEL.'];
    }

    $fechaOriginal = $datosGenerales->getAttribute('FechaHoraEmision');
    try {
        $fecha = (new DateTime($fechaOriginal))->format('Y-m-d');
    } catch (Exception $e) {
        return ['exito' => false, 'mensaje' => 'El XML contiene una fecha de emisión inválida.'];
    }

    $iva = 0;
    $totalesIva = $xpath->query('//*[local-name()="Totales"]//*[local-name()="TotalImpuesto"][@NombreCorto="IVA"]');
    if ($totalesIva) {
        foreach ($totalesIva as $totalIva) {
            $iva += (float)$totalIva->getAttribute('TotalMontoImpuesto');
        }
    }

    if ($iva == 0) {
        $impuestos = $xpath->query('//*[local-name()="Items"]//*[local-name()="Impuesto"]');
        if ($impuestos) {
            foreach ($impuestos as $impuesto) {
                $nombreImpuesto = $xpath->query('./*[local-name()="NombreCorto"]', $impuesto);
                $montoImpuesto = $xpath->query('./*[local-name()="MontoImpuesto"]', $impuesto);
                if ($nombreImpuesto && $nombreImpuesto->length > 0 &&
                    $nombreImpuesto->item(0)->textContent === 'IVA' &&
                    $montoImpuesto && $montoImpuesto->length > 0) {
                    $iva += (float)$montoImpuesto->item(0)->textContent;
                }
            }
        }
    }

    $descripcion = '';
    $generales = $xpath->query('//*[local-name()="Items"]/*[local-name()="Item"]/*[local-name()="Descripcion"]');

    if ($generales && $generales->length > 0) {
        $descripcion = trim($generales->item(0)->textContent);
    }

    $nitcertificador = 0;
    $certificacion = $xpath->query('//*[local-name()="Certificacion"]/*[local-name()="NITCertificador"]');

    if ($certificacion && $certificacion->length > 0) {
        $nitcertificador = $certificacion->item(0)->textContent;
    }

    $total = trim($granTotal->textContent);
    $compra = (object)[
        'idempresa' => (int)$idempresa,
        'fecha' => $fecha,
        'tipofactura' => $datosGenerales->getAttribute('Tipo'),
        'serie' => $autorizacion->getAttribute('Serie'),
        'numero' => $autorizacion->getAttribute('Numero'),
        'nit' => $emisor->getAttribute('NITEmisor'),
        'nombre' => $emisor->getAttribute('NombreEmisor'),
        'moneda' => $datosGenerales->getAttribute('CodigoMoneda'),
        'tipocompra' => $datosGenerales->getAttribute('BienOServicio'),
        'descripcion' => $descripcion,
        'total' => $total,
        'iva' => $iva,
        'anulado' => false,
        'idp' => 0,
        'tasa_municipal' => 0,
        'usuario' => (int)$usuario,
        'firma' => trim($autorizacion->textContent),
        'nitcertificador' => $nitcertificador,
    ];

    if ($compra->idempresa <= 0 || $compra->usuario <= 0 ||
        $compra->serie === '' || $compra->numero === '' || $compra->nit === '' ||
        $compra->tipofactura === '' || $compra->moneda === '' || !is_numeric($total)) {
        return ['exito' => false, 'mensaje' => 'El XML no contiene todos los datos requeridos para registrar la compra.'];
    }

    return ['exito' => true, 'compra' => $compra];
}

$app->post('/compras_masivas', function () {
    date_default_timezone_set("America/Guatemala");
    $d = json_decode(file_get_contents('php://input'));
    $db = new dbcpm();
    $compras = [];
    $ya_existen = [];
    $con_problemas = [];
    $insertadas = [];
    $archivos = [];
    $idempresa = 0;
    $usuario = 0;

    if (is_object($d) && isset($d->archivos)) {
        $archivos = is_array($d->archivos) ? $d->archivos : [$d->archivos];
        $idempresa = isset($d->idempresa) ? $d->idempresa : 0;
        $usuario = isset($d->usuario) ? $d->usuario : 0;
    } elseif (is_array($d) && isset($d[0]->content)) {
        $archivos = $d;
    } elseif (is_array($d)) {
        $compras = $d;
    }

    foreach ($archivos as $archivo) {
        $nombreArchivo = isset($archivo->name) ? $archivo->name : 'archivo seleccionado';
        $contenido = isset($archivo->content) ? $archivo->content : '';
        $resultado = compraDesdeXmlFel($contenido, $idempresa, $usuario);

        if (!$resultado['exito']) {
            $con_problemas[] = [
                'archivo' => $nombreArchivo,
                'problema' => $resultado['mensaje']
            ];
            continue;
        }

        $compras[] = $resultado['compra'];
    }

    $total = count($compras) + count($con_problemas);

    foreach ($compras as $compra) {
        $compra->ingreso = date("Y-m-d");
        $compra->mes = date("m");

        if (!$compra->anulado) {
            $existe = $db->getOneField("SELECT id FROM compra WHERE serie = '$compra->serie' AND documento = '$compra->numero' AND idempresa = $compra->idempresa") > 0;
            $periodo = $db->getOneField("SELECT abierto FROM periodocontable WHERE '$compra->ingreso' BETWEEN del AND al") > 0;

            if ($existe) {
                $ya_existen[] = ['serie' => $compra->serie, 'documento' => $compra->numero];
                continue;
            }

            if (!$periodo) {
                $con_problemas[] = ['serie' => $compra->serie, 'documento' => $compra->numero, 'problema' => 'Periodo contable cerrado', 'fecha' => $compra->ingreso];
                continue;
            }

            $insertada = insertarCompra($db, $compra);
            if (!$insertada['exito']) {
                $con_problemas[] = ['serie' => $compra->serie, 'documento' => $compra->numero, 'problema' => $insertada['mensaje']];
            } else {
                $insertadas[] = ['serie' => $compra->serie, 'documento' => $compra->numero];
            }
        }
    }

    print json_encode([
        'ya_existen' => $ya_existen,
        'insertadas' => $insertadas,
        'con_problemas' => $con_problemas,
        'total' => $total
    ]);
});

function insertarBitacora ($db, $idorigen, $origen, $idusuario, $movimiento, $antes = null) {
    if ($idorigen == 0 || $origen == 0 || $idusuario == 0 || $movimiento == '') {
        return;
    }

    $resultado = $db->getQuery("SELECT * FROM compra WHERE id = $idorigen");
    $despues = isset($resultado[0]) ? $resultado[0] : null;

    $query = "INSERT INTO bitacora(idorigen, origen, fecha, idusuario, movimiento, antes, despues) VALUES 
    ($idorigen, $origen, DATE_FORMAT(NOW(), '%Y-%m-%d'), $idusuario, '$movimiento', " 
    . ($antes ? "'" . json_encode($antes) . "'" : 'NULL') . ", " . ($despues !== null ? "'" . json_encode($despues) . "'" : 'NULL') . ")";
    $db->doQuery($query);
}

function insertarCompra ($db, $c) {
    // primero traer todos los id para para insertar
    // tipo de factura
    $c->idtipofactura = $db->getOneField("SELECT id FROM tipofactura WHERE siglasfel = '$c->tipofactura'");

    if (!isset($c->idtipofactura) || $c->idtipofactura == 0) {
        return ['exito' => false, 'mensaje' => "No se encontró el tipo de factura con siglas FEL: $c->tipofactura."];
    }

    // proveedor 
    // agergar guion por si asi esta ingresado en el sistema
    $c->posible_nit = substr($c->nit, 0, -1) . '-' . substr($c->nit, -1);
    $c->idproveedor = $db->getOneField("SELECT id FROM proveedor WHERE nit = '$c->posible_nit' OR nit = '$c->nit'");

    if (!isset($c->idproveedor) || $c->idproveedor == 0) {
        return ['exito' => false, 'mensaje' => "No se encontró el proveedor con NIT: $c->nit ($c->nombre)."];
    }

    $c->concepto = $c->descripcion;

    if ($c->descripcion == NULL || $c->descripcion == '') {
        $c->concepto = $db->getOneField("SELECT concepto FROM proveedor WHERE id = $c->idproveedor");

        if ($c->concepto == '' || $c->concepto == NULL) {
            $c->concepto = 'IGRESO AUTOMATICO';
        }
    }

    // moneda 
    $c->idmoneda = $db->getOneField("SELECT id FROM moneda WHERE codgface = '$c->moneda'");

    if (!isset($c->idmoneda) || $c->idmoneda == 0) {
        return ['exito' => false, 'mensaje' => "No se encontró la moneda con código GFACE: $c->moneda."];
    }

    // tipocompra 
    $c->idtipocompra = $c->tipocompra === 'B' ? 1 : 2; 

    // subtotal 
    $c->subtotal = $c->total - $c->iva;

    // certificador para representarlo en la factura
    $c->idcertificador = $db->getOneField("SELECT id FROM certificador_fel WHERE nit = '$c->nitcertificador'");

    // falta desarrollo de impuestos
    // ...

    if ($c->idtipofactura > 0 && $c->idproveedor > 0 && $c->idmoneda > 0) {
        $query = "INSERT INTO compra(serie, documento, fechafactura, fechaingreso, idtipofactura, idproveedor, idempresa, mesiva, conceptomayor, 
        totfact, subtotal, iva, pendiente, idusuario, idtipocompra, carga, firmaelectronica, idcertificador) 
        VALUES ('$c->serie', '$c->numero', '$c->fecha', '$c->ingreso', $c->idtipofactura, $c->idproveedor, $c->idempresa, $c->mes, '$c->concepto', 
        $c->total, $c->subtotal, $c->iva, 1, $c->usuario, $c->idtipocompra, 1, '$c->firma', $c->idcertificador)";
        $db->doQuery($query);
        $lastid = $db->getLastId();
        $c->id = $lastid;
        return ['exito' => true, 'mensaje' => "Compra insertada correctamente.", 'id' => $lastid, 'compra' => $c];
    }
}

function insertarDetalleContableMasivo ($db, $c) {
    $idcuentas = [];
    $haber = [];
    $debe = [];
    $cuentas_proveedor = [];

    // para sbaer cuantos insertar
    $cntDetalles = 0;

    // para saber que cuentas traer
    $tipo = 0;

    // cunetas contables generales 
    $cnt_proveedores = (int)$db->getOneField("SELECT idcuentac FROM detcontempresa WHERE idempresa = $c->idempresa AND idtipoconfig = 3");

    if (!$cnt_proveedores || $cnt_proveedores == 0) {
        return ['exito' => false, 'mensaje' => "Detalle incompleto."];
    } 

    $cnt_proveedor = $db->getQuery("SELECT a.idcuentac FROM detcontprov a INNER JOIN cuentac b ON a.idcuentac = b.id WHERE a.idproveedor = $c->idproveedor AND b.idempresa = $c->idempresa");

    if (!$cnt_proveedor || $cnt_proveedor == 0 || count($cnt_proveedor) > 0) {
        return ['exito' => false, 'mensaje' => "Detalle incompleto."];
    } 

    if (count($cnt_proveedor) > 1) {
        $mensaje = "Proveedor con varias cuentas, seleccionar una.";
        $cuentas_proveedor = $cnt_proveedor;
    }

    // validar si trae iva
    if ($c->iva > 0) { 
        $cntDetalles = 3;
        $tipo = 2;

        // traer cuenta necesaria
        $cnt_iva = $db->getOneField("SELECT idcuentac FROM detcontempresa WHERE idempresa = $c->idempresa AND idtipoconfig = 2");

    } else {
        $cntDetalles = 2;
        $tipo = 1;
    }
    // desarrollar para mas impuestos
    // ...

    switch ($tipo) {
        case 1:
            array_push($idcuentas, $cnt_proveedor[0]->idcuentac, $cnt_proveedores);
            array_push($debe, $c->subtotal, 0.00);
            array_push($haber, 0.00, $c->total);
            break;
        case 2:
            array_push($idcuentas, $cnt_proveedor[0]->idcuentac, $cnt_iva, $cnt_proveedores);
            array_push($debe, $c->subtotal, $c->iva, 0.00);
            array_push($haber, 0.00, 0.00, $c->total);
            break;
    }

    for ($i = 0; $i < $cntDetalles; $i++) {
        $cuenta = $cuentas[$i];
        $debe = $debes[$i];
        $haber = $haberes[$i];

        $query = "INSERT INTO detallecontable (origen, idorigen, idcuenta, debe, haber, conceptomayor, activada)
                    VALUES (2, $c->id, $cuenta, $debe, $haber, '$c->concepto', 1)";
        $db->doQuery($query);

        if (!($db->getLastId() > 0)) {
            return ['exito' => false, 'mensaje' => "Detalle incompleto."];
        }
    }

    if (count($cuentas_proveedor) > 0) {
        return ['exito' => true, 'mensaje' => $mensaje, 'cuentas' => $cuentas_proveedor];
    } else {
        return ['exito' => true, 'mensaje' => "Detalle insertado con exito."];
    }
}

$app->get('/compras_pendientes/:idempresa', function ($idempresa) {
    $db = new dbcpm;

    $query = "SELECT 
                a.id,
                a.idempresa,
                a.idtipofactura,
                a.idproveedor,
                b.nit,
                b.nombre AS proveedor,
                a.serie,
                a.documento,
                a.fechaingreso,
                a.mesiva,
                a.fechafactura,
                a.idtipocompra,
                totfact,
                a.subtotal,
                a.iva,
                a.conceptomayor,
                a.idmoneda,
                a.tipocambio
            FROM
                compra a
                    INNER JOIN
                proveedor b ON a.idproveedor = b.id
            WHERE
                a.carga = 1 AND pendiente = 1
                    AND a.idempresa = $idempresa";
    $compras = $db->getQuery($query);

    print json_encode($compras);
    return;
});

$app->get('/print_factura/:idcompra', function ($idcompra) {
    $db = new dbcpm;

    $query = "SELECT 
            a.id,
            b.nombre AS proveedor,
            b.nit,
            b.direccion,
            c.nit AS nit_empresa,
            c.nomempresa AS empresa,
            a.firmaelectronica AS firma,
            a.serie,
            a.documento AS numero,
            DATE_FORMAT(a.fechafactura, '%d/%m/%Y') AS fecha,
            d.codgface AS moneda,
            e.desctipocompra AS tipo,
            a.conceptomayor AS concepto,
            f.desctipofact AS factura,
            a.totfact AS total,
            a.subtotal,
            a.iva,
            d.simbolo AS simbolo,
        FROM
            compra a
                INNER JOIN
            proveedor b ON a.idproveedor = b.id
                INNER JOIN
            empresa c ON a.idempresa = c.id
                INNER JOIN
            moneda d ON a.idmoneda = d.id
                INNER JOIN
            tipocompra e ON a.idtipocompra = e.id
                INNER JOIN
            tipofactura f ON a.idtipofactura = f.id
        WHERE
            a.id = $idcompra";
    $compra = $db->getQuery($query)[0];
    print json_encode($compra);
});

$app->run();