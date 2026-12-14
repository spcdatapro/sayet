(function () {

    var reembolsoctrl = angular.module('cpm.reembolsoctrl', []);

    reembolsoctrl.controller('reembolsoCtrl', [
        '$scope', 'reembolsoSrvc', 'monedaSrvc', 'authSrvc', 'empresaSrvc', '$route', '$confirm', 'tipoReembolsoSrvc', 'DTOptionsBuilder', '$filter', 'tipoFacturaSrvc', 'tipoCompraSrvc', 'detContSrvc', 'cuentacSrvc',
        'toaster', '$uibModal', 'tipoMovTranBanSrvc', 'bancoSrvc', 'beneficiarioSrvc', 'tipoCombustibleSrvc', 'proveedorSrvc', 'localStorageSrvc', '$location', 'proyectoSrvc', 'tipogastoSrvc', 'periodoContableSrvc',
        'presupuestoSrvc', 'compraSrvc', 'periodoIvaSrvc', 'Upload', '$window', 'jsReportSrvc',
        ($scope, reembolsoSrvc, monedaSrvc, authSrvc, empresaSrvc, $route, $confirm, tipoReembolsoSrvc, DTOptionsBuilder, $filter, tipoFacturaSrvc, tipoCompraSrvc, detContSrvc, cuentacSrvc,
            toaster, $uibModal, tipoMovTranBanSrvc, bancoSrvc, beneficiarioSrvc, tipoCombustibleSrvc, proveedorSrvc, localStorageSrvc, $location, proyectoSrvc, tipogastoSrvc, periodoContableSrvc,
            presupuestoSrvc, compraSrvc, periodoIvaSrvc, Upload, $window, jsReportSrvc
        ) => {

            $scope.monedas = [];
            $scope.dectc = 2;
            $scope.permiso = {};
            $scope.reembolsos = [];
            $scope.reembolso = {};
            $scope.tiposreembolso = [];
            $scope.tiposreembolsosrch = [{ id: "0", desctiporeembolso: "Todos" }];
            $scope.compras = [];
            $scope.compra = {};
            $scope.tiposfactura = [];
            $scope.tiposcompra = [];
            $scope.reemstr = '';
            $scope.comprastr = '';
            $scope.origen = 2;
            $scope.detcont = { debe: 0.00, haber: 0.00 };
            $scope.cuentasc = [];
            $scope.beneficiarios = [];
            $scope.tiposmov = [];
            $scope.bancos = [];
            $scope.detcontreem = [];
            $scope.origenReembolsos = 5;
            $scope.tranban = [];
            $scope.dataToPrint = [];
            $scope.total = { debe: 0.00, haber: 0.00 };
            $scope.combustibles = [];
            $scope.infocompras = { cantidad: 0, sumtotfact: 0.00 }
            $scope.uid = 0;
            $scope.proyectos = [];
            $scope.unidades = [];
            $scope.subtiposgasto = [];
            $scope.periodoCerrado = false;
            $scope.params = {
                idemp: undefined, estatus: 1, tipo: undefined, fdel: moment().startOf('month').toDate(), fal: moment().endOf('month').toDate(),
                fdelstr: undefined, falstr: undefined
            };
            $scope.mismo = false;
            $scope.presupuesto = {};
            $scope.ot = {};
            var prov = { id: 0, concepto: null, retensionisr: 0 };
            $scope.ots = [];
            $scope.creador_compra = undefined;
            $scope.ultimo_compra = undefined;
            var periodoIva = true;
            $scope.compras_pendientes = [];
            $scope.preingresada = false;

            function getReembolsoInicial() {
                const idreembolso = localStorageSrvc.get('idreembolso');
                if (idreembolso != null && idreembolso != undefined) {
                    localStorageSrvc.clear('idreembolso');
                    $scope.getReembolso(+idreembolso);
                }
            };


            $scope.selLiquidacion = idcuenta => {
                // para cambiar cuenta de liquidacion en todas las compras si ya hay un reembolso
                if ($scope.reembolso.id && $scope.reembolso.id > 0 && $scope.infocompras.cantidad > 0) {
                    $confirm({ text: '¿Seguro(a) de seleccionar esta cuenta para liquidación? Se asignará a este reembolso y a todas sus compras.', title: 'Seleccionar cuenta de liquidación', ok: 'Sí', cancel: 'No' }).then(() => {
                        reembolsoSrvc.editRow({ id: $scope.reembolso.id, idcuentac: idcuenta, idempresa: $scope.reembolso.idempresa, idusuario: $scope.uid }, 'ucnt').then(d => {
                            $scope.reembolso.idcuentaliq = idcuenta;
                            toaster.pop({ type: d.tipo, title: 'Modificar cuenta de liquidación', body: d.mensaje });
                        });
                    });
                    $scope.getReembolso($scope.reembolso.id);
                } else {
                    return;
                }
            }

            $scope.dtOptions = DTOptionsBuilder.newOptions().withPaginationType('full_numbers').withBootstrap()
                .withBootstrapOptions({
                    pagination: {
                        classes: {
                            ul: 'pagination pagination-sm'
                        }
                    }
                })
                .withOption('ordering', true)
                .withOption('responsive', true);

            $scope.dtOptionsDetCont = DTOptionsBuilder.newOptions().withBootstrap()
                .withBootstrapOptions({
                    pagination: {
                        classes: {
                            ul: 'pagination pagination-sm'
                        }
                    }
                })
                .withOption('responsive', true)
                .withOption('paging', false)
                .withOption('searching', false)
                .withOption('info', false)
                .withOption('ordering', false);
            //.withOption('fnRowCallback', rowCallback);

            authSrvc.getSession().then(async (usrLogged) => {
                await $scope.esDePresupuesto();
                usrLogged.workingon = $scope.presupuesto.idempresa || usrLogged.workingon;
                // console.log('USR = ', usrLogged);
                if (parseInt(usrLogged.workingon) > 0) {
                    $scope.params.idemp = +usrLogged.workingon;
                    $scope.uid = +usrLogged.uid;
                    $scope.nombre = usrLogged.nombre;
                    authSrvc.gpr({ idusuario: parseInt(usrLogged.uid), ruta: $route.current.params.name }).then((d) => {
                        $scope.permiso = d;
                        // console.log($scope.permiso);
                        empresaSrvc.getEmpresa(parseInt(usrLogged.workingon)).then((d) => {
                            $scope.reembolso.idempresa = parseInt(d[0].id);
                            compraSrvc.comprasPendientes(d[0].id).then(c => $scope.compras_pendientes = c);
                            $scope.dectc = parseInt(d[0].dectc);
                            if (!$scope.presupuesto.id) {
                                $scope.resetReembolso();
                                $scope.resetCompra();
                            }
                            $scope.getLstReembolsos();
                            $scope.loadProyectos();
                            presupuestoSrvc.lstPagosOt($scope.reembolso.idempresa).then(function (d) { $scope.ots = d; });
                            cuentacSrvc.getByTipo($scope.reembolso.idempresa, 0).then(function (d) { $scope.cuentasc = d; });
                        });
                    });

                    beneficiarioSrvc.lstBeneficiarios().then(d => {
                        beneficiarioSrvc.getBeneUsuario(usrLogged.uid).then(autorizado => {
                            let idbeneficiarios = [];
                            autorizado.forEach(aut => {
                                idbeneficiarios.push(aut.id);
                            });
                            $scope.beneficiarios = idbeneficiarios.length > 0 ? d.filter(beneficiario => idbeneficiarios.includes(beneficiario.id)) : d;
                        });
                        // $scope.beneficiarios = d;
                    });

                    tipogastoSrvc.lstSubTipoGasto().then(d => {
                        tipogastoSrvc.getTipogastoUsuario(usrLogged.uid).then(autorizado => {
                            let idtipogastos = [];
                            autorizado.forEach(aut => {
                                idtipogastos.push(aut.id);
                            });

                            $scope.subtiposgasto = idtipogastos.length > 0 ? d.filter(subtipogasto => idtipogastos.includes(subtipogasto.idtipogasto)) : d;
                            // $scope.subtiposgasto = d;
                        });
                    });
                }
            });

            $scope.enviarAprobacion = obj => {
                $confirm({ text: '¿Seguro(a) de enviar este reembolso a aprobación? No se podrán hacer modificaciones hasta que sea aprobado o rechazado.', title: 'Enviar a aprobación', ok: 'Sí', cancel: 'No' }).then(() => {
                    reembolsoSrvc.editRow(obj, 'env').then(d => {
                        $scope.getLstReembolsos();
                        $scope.getReembolso(obj.id);
                        toaster.pop('info', 'Enviado a aprobación', 'El reembolso No. ' + obj.id + ' fue enviado a aprobación', 'timeout:1500');
                    });
                });
            }

            $scope.esDePresupuesto = async () => {
                if (+$scope.idot > 0 && !$scope.ot.id) {
                    // console.log('ID OT DESDE REEMBOLSO = ', +$scope.idot);
                    $scope.params.idot = +$scope.idot;
                    await presupuestoSrvc.getOt($scope.idot).then(d => {
                        $scope.ot = d[0];
                        $scope.getReembolso(0, $scope.params.idot);
                    });
                    await presupuestoSrvc.getPresupuesto($scope.ot.idpresupuesto).then(d => { $scope.presupuesto = d[0]; });
                }
            };

            tipoReembolsoSrvc.lstTiposReembolso().then(function (d) {
                $scope.tiposreembolso = d;
                $scope.tiposreembolsosrch = $scope.tiposreembolsosrch.concat(d);

            });

            tipoFacturaSrvc.lstTiposFactura().then(function (d) {
                for (var i = 0; i < d.length; i++) {
                    d[i].generaiva = parseInt(d[i].generaiva) === 1;
                    d[i].paracompra = parseInt(d[i].paracompra);
                }
                if (!$scope.permiso.m) {
                    $scope.tiposfactura = d.filter(function (item) {
                        return [1, 3, 5, 14].indexOf(parseInt(item.id)) !== -1;
                    });
                } else {
                    $scope.tiposfactura = d;
                }
            });

            tipoCompraSrvc.lstTiposCompra().then(function (d) { $scope.tiposcompra = d; });

            $scope.selBene = (obj) => {
                // console.log(obj);
                $scope.reembolso.beneficiario = obj[0].nombre;
                $scope.reembolso.fondoasignado = +obj[0].fondo;
            }

            function normalizaNombre(valor) {
                return (valor || '')
                    .toString()
                    .toLowerCase()
                    .normalize('NFD')
                    .replace(/[\u0300-\u036f]/g, '')
                    .replace(/[^a-z0-9\s]/g, ' ')
                    .replace(/\s+/g, ' ')
                    .trim();
            }

            function nombresSonSimilares(nombreUsuario, nombreBeneficiario) {
                var usr = normalizaNombre(nombreUsuario);
                var ben = normalizaNombre(nombreBeneficiario);

                if (!usr || !ben) {
                    return false;
                }

                if (usr === ben || usr.indexOf(ben) !== -1 || ben.indexOf(usr) !== -1) {
                    return true;
                }

                var tokensUsr = usr.split(' ').filter(function (t) { return t.length >= 3; });
                var matches = 0;

                for (var i = 0; i < tokensUsr.length; i++) {
                    if (ben.indexOf(tokensUsr[i]) !== -1) {
                        matches++;
                    }
                }

                return tokensUsr.length > 0 && matches > 0;
            }

            function filtraBeneficiariosPorUsuario(lstBeneficiarios) {
                if (!$scope.nombre) {
                    return lstBeneficiarios;
                }

                return (lstBeneficiarios || []).filter(function (beneficiario) {
                    return nombresSonSimilares($scope.nombre, beneficiario.nombre);
                });
            }

            $scope.loadUnidadesProyecto = (idproyecto) => proyectoSrvc.lstUnidadesProyecto(+idproyecto).then((d) => $scope.unidades = d);

            $scope.loadProyectos = () => {
                // console.log('REEMBOLSO = ', $scope.reembolso);
                if (+$scope.reembolso.idempresa) {
                    proyectoSrvc.lstProyectosPorEmpresa($scope.reembolso.idempresa, $scope.uid).then(d => $scope.proyectos = d);
                }
            }

            $scope.proyectoSelected = (item) => $scope.loadUnidadesProyecto(item.id);

            tipoCombustibleSrvc.lstTiposCombustible().then(function (d) {
                for (var i = 0; i < d.length; i++) {
                    d[i].id = parseInt(d[i].id);
                    d[i].impuesto = parseFloat(parseFloat(d[i].impuesto).toFixed(2));
                }
                $scope.combustibles = d;
            });

            function procDataReemb(d) {
                for (var i = 0; i < d.length; i++) {
                    d[i].id = parseInt(d[i].id);
                    d[i].idempresa = parseInt(d[i].idempresa);
                    d[i].finicio = moment(d[i].finicio).toDate();
                    d[i].ffin = !moment(d[i].ffin).isValid() ? null : moment(d[i].ffin).toDate();
                    d[i].estatus = parseInt(d[i].estatus);
                    d[i].idtiporeembolso = parseInt(d[i].idtiporeembolso);
                    d[i].idbeneficiario = parseInt(d[i].idbeneficiario);
                    d[i].totreembolso = parseFloat(parseFloat(d[i].totreembolso).toFixed(2));
                    d[i].fondoasignado = parseFloat(parseFloat(d[i].fondoasignado).toFixed(2));
                    d[i].idsubtipogasto = parseInt(d[i].idsubtipogasto) == 0 ? undefined : d[i].idsubtipogasto;
                }
                return d;
            }

            function procDataCompras(d) {
                for (var i = 0; i < d.length; i++) {
                    d[i].id = parseInt(d[i].id);
                    d[i].idempresa = parseInt(d[i].idempresa);
                    d[i].idreembolso = parseInt(d[i].idreembolso);
                    d[i].idtipofactura = parseInt(d[i].idtipofactura);
                    d[i].documento = parseInt(d[i].documento);
                    d[i].fechaingreso = moment(d[i].fechaingreso).toDate();
                    d[i].mesiva = parseInt(d[i].mesiva);
                    d[i].fechafactura = moment(d[i].fechafactura).toDate();
                    d[i].idtipocompra = parseInt(d[i].idtipocompra);
                    d[i].idtipocombustible = parseInt(d[i].idtipocombustible);
                    d[i].revisada = parseInt(d[i].revisada);
                    d[i].totfact = parseFloat(d[i].totfact).toFixed(2);
                    d[i].subtotal = parseFloat(d[i].subtotal).toFixed(2);
                    d[i].iva = parseFloat(d[i].iva).toFixed(2);
                    d[i].idmoneda = parseInt(d[i].idmoneda);
                    d[i].tipocambio = parseFloat(d[i].tipocambio).toFixed($scope.dectc);
                    d[i].idproveedor = parseInt(d[i].idproveedor);
                    d[i].retenerisr = parseInt(d[i].retenerisr);
                    d[i].isr = parseFloat(d[i].isr).toFixed(2);
                    d[i].idp = parseFloat(d[i].idp).toFixed(2);
                    d[i].galones = parseFloat(d[i].galones).toFixed(2);
                    d[i].detcont = [];
                    d[i].retiva = +d[i].retiva;
                }
                return d;
            }

            $scope.resetReembolso = function () {
                $scope.reembolso = {
                    idempresa: !$scope.presupuesto.idempresa ? $scope.reembolso.idempresa : $scope.presupuesto.idempresa,
                    finicio: moment().toDate(),
                    ffin: null,
                    beneficiario: '',
                    idbeneficiario: 0,
                    tblbeneficiario: '',
                    estatus: 1,
                    fondoasignado: undefined,
                    idsubtipogasto: undefined,
                    idcuentaliq: undefined
                };
                $scope.reemstr = '';
                $scope.resetCompra();
                $scope.detcontreem = [];
                $scope.tranban = [];
                $scope.periodoCerrado = false;
                goTop();
            };

            $scope.resetCompra = function () {
                $scope.compra = {
                    idempresa: !$scope.presupuesto.idempresa ? parseInt($scope.reembolso.idempresa) : +$scope.presupuesto.idempresa,
                    idreembolso: 0,
                    idproveedor: 0,
                    proveedor: '',
                    nit: '',
                    fechaingreso: moment().toDate(),
                    mesiva: moment().month() + 1,
                    fechafactura: moment().toDate(),
                    idtipocompra: 0,
                    totfact: 0.00,
                    noafecto: 0.00,
                    subtotal: 0.00,
                    iva: 0.00,
                    idmoneda: 1,
                    tipocambio: parseFloat('1').toFixed($scope.dectc),
                    objTipoFactura: {},
                    conceptomayor: '',
                    retenerisr: 0,
                    isr: 0.00,
                    objTipoCombustible: [],
                    idtipocombustible: 0,
                    galones: 0.00,
                    idp: 0.00,
                    revisada: 0,
                    idproyecto: !$scope.presupuesto.idproyecto ? undefined : $scope.presupuesto.idproyecto,
                    idunidad: undefined,
                    idsubtipogasto: $scope.reembolso ? ($scope.reembolso.objTipoReembolso && +$scope.reembolso.objTipoReembolso.id == 1 ? $scope.reembolso.idsubtipogasto : undefined) : undefined,
                    ordentrabajo: undefined,
                    retiva: 0.00
                };
                // console.log($scope.compra);
                if (!!$scope.reembolso.objTipoReembolso && !!$scope.reembolso.objTipoReembolso.id) {
                    if (+$scope.reembolso.objTipoReembolso.id === 1) {
                        $scope.compra.idproyecto = $scope.reembolso.idproyecto;
                    }
                }

                $scope.comprastr = '';
                $scope.$broadcast('angucomplete-alt:clearInput', 'txtNit');
                $scope.periodoCerrado = false;
                $scope.unidades = [];
                $scope.compra.objTipoFactura = $filter('getById')($scope.tiposfactura, 1);
                $scope.compra.objTipoCompra = $filter('getById')($scope.tiposcompra, 1);
                goTop();
            };

            $scope.getLstReembolsos = function () {
                // console.log($scope.params);
                $scope.params.idusuario = $scope.permiso.m ? 0 : $scope.uid;
                $scope.params.fdelstr = moment($scope.params.fdel).format('YYYY-MM-DD');
                $scope.params.falstr = moment($scope.params.fal).format('YYYY-MM-DD');
                reembolsoSrvc.lstReembolsosPost($scope.params).then((d) => {
                    $scope.reembolsos = procDataReemb(d);
                    getReembolsoInicial();
                });
            };

            $scope.getDetReem = function (idreem) {
                reembolsoSrvc.lstCompras(idreem).then(function (d) {
                    $scope.compras = procDataCompras(d);

                    $scope.infocompras.cantidad = $scope.compras.length;
                    $scope.infocompras.sumtotfact = 0.00;
                    for (var i = 0; i < $scope.infocompras.cantidad; i++) {
                        $scope.infocompras.sumtotfact += parseFloat($scope.compras[i].totfact);
                    }

                    $scope.infocompras.sumtotfact = parseFloat(parseFloat($scope.infocompras.sumtotfact).toFixed(2));

                });
            };

            $scope.getReembolso = function (idreembolso, idot) {
                $scope.creador = undefined;
                $scope.ultimo_usuario = undefined;
                $scope.resetCompra();
                $scope.detcontreem = [];
                reembolsoSrvc.getReembolso(idreembolso, idot).then(function (d) {
                    if (d.length > 0) {
                        $scope.reembolso = procDataReemb(d)[0];
                        authSrvc.getPerfil($scope.reembolso.idusuario).then((usr) => { $scope.creador = usr[0].iniciales });
                        $scope.mismo = +$scope.reembolso.idusuario === +$scope.uid;
                        if ($scope.reembolso.ultusuario > 0) {
                            authSrvc.getPerfil($scope.reembolso.ultusuario).then((usr) => { $scope.ultimo_usuario = usr[0].iniciales });
                        }
                        $scope.reembolso.objTipoReembolso = $filter('getById')($scope.tiposreembolso, $scope.reembolso.idtiporeembolso);
                        $scope.reembolso.objBeneficiario = [$filter('getById')($scope.beneficiarios, $scope.reembolso.idbeneficiario)];
                        $scope.reemstr = $scope.reembolso.tipo + ', No. ' + $filter('padNumber')($scope.reembolso.id, 5) + ', Iniciando el ' + moment($scope.reembolso.finicio).format('DD/MM/YYYY') + ', ' + $scope.reembolso.beneficiario;
                        $scope.getDetReem($scope.reembolso.id);
                        bancoSrvc.lstBancosActivos($scope.reembolso.idempresa).then(function (d) { $scope.bancos = d; });
                        tipoMovTranBanSrvc.getBySuma(0).then(function (d) { $scope.tiposmov = d; });
                        reembolsoSrvc.getTranBan($scope.reembolso.id).then(function (d) { $scope.tranban = d; });
                        detContSrvc.lstDetalleCont($scope.origenReembolsos, $scope.reembolso.id).then(function (d) {
                            for (var i = 0; i < d.length; i++) {
                                d[i].debe = parseFloat(parseFloat(d[i].debe).toFixed(2));
                                d[i].haber = parseFloat(parseFloat(d[i].haber).toFixed(2));
                            }
                            $scope.detcontreem = d;
                        });
                    } else {
                        if (!$scope.presupuesto.id) {
                            $scope.resetReembolso();
                        }
                        $scope.reembolso.objBeneficiario = [$filter('getById')($scope.beneficiarios, $scope.presupuesto.idproveedor)];
                        $scope.reembolso.idempresa = $scope.presupuesto.idempresa;
                    }
                    $scope.resetCompra();
                    $scope.loadProyectos();
                    $scope.loadOTAdjuntos($scope.reembolso.id);
                    goTop();
                });
            };

            $scope.addReembolso = function (obj) {
                //obj.idempresa = obj.idempresa;
                obj.finiciostr = moment(obj.finicio).format('YYYY-MM-DD');
                obj.ffinstr = !moment(obj.ffin).isValid() ? '' : moment(obj.ffin).format('YYYY-MM-DD');
                obj.idbeneficiario = obj.objBeneficiario[0].id;
                obj.tblbeneficiario = obj.tblbeneficiario != null && obj.tblbeneficiario != undefined ? obj.tblbeneficiario : '';
                obj.estatus = 1;
                obj.idtiporeembolso = obj.objTipoReembolso.id;
                obj.fondoasignado = obj.fondoasignado != null && obj.fondoasignado != undefined && +obj.idtiporeembolso == 2 ? obj.fondoasignado : 0.00;
                obj.idsubtipogasto = obj.idsubtipogasto != null && obj.idsubtipogasto != undefined && +obj.idtiporeembolso == 1 ? obj.idsubtipogasto : 0;
                obj.idcuentaliq = !!obj.idcuentaliq ? obj.idcuentaliq : 0;
                obj.ordentrabajo = obj.ordentrabajo != null && obj.ordentrabajo != undefined ? obj.ordentrabajo : 0;
                obj.idusuario = $scope.uid;
                reembolsoSrvc.editRow(obj, 'c').then(function (d) {
                    $scope.getLstReembolsos();
                    $scope.getReembolso(parseInt(d.lastid));
                });
            };

            $scope.updReembolso = function (obj) {
                obj.finiciostr = moment(obj.finicio).format('YYYY-MM-DD');
                obj.ffinstr = !moment(obj.ffin).isValid() ? '' : moment(obj.ffin).format('YYYY-MM-DD');
                obj.idbeneficiario = obj.objBeneficiario[0].id;
                obj.tblbeneficiario = obj.tblbeneficiario != null && obj.tblbeneficiario != undefined ? obj.tblbeneficiario : '';
                obj.idtiporeembolso = obj.objTipoReembolso.id;
                obj.fondoasignado = obj.fondoasignado != null && obj.fondoasignado != undefined && +obj.idtiporeembolso == 2 ? obj.fondoasignado : 0.00;
                obj.idsubtipogasto = obj.idsubtipogasto != null && obj.idsubtipogasto != undefined && +obj.idtiporeembolso == 1 ? obj.idsubtipogasto : 0;
                obj.idcuentaliq = !!obj.idcuentaliq ? obj.idcuentaliq : 0;
                obj.ordentrabajo = obj.ordentrabajo != null && obj.ordentrabajo != undefined ? obj.ordentrabajo : 0;
                obj.idusuario = $scope.uid;
                reembolsoSrvc.editRow(obj, 'u').then(function () {
                    $scope.getLstReembolsos();
                });
            };

            $scope.delReembolso = function (obj) {
                $confirm({
                    text: '¿Seguro(a) de eliminar este reembolso? (También se eliminará su detalle)',
                    title: 'Eliminar reembolso', ok: 'Sí', cancel: 'No'
                }).then(function () {
                    reembolsoSrvc.editRow({ id: obj.id, origen: $scope.origen }, 'd').then(function () {
                        $scope.getLstReembolsos();
                        $scope.resetReembolso();
                    });
                });
            };

            function esCombustible() {
                if ($scope.compra.objTipoCompra != null && $scope.compra.objTipoCompra != undefined) {
                    if ($scope.compra.objTipoCompra.id != null && $scope.compra.objTipoCompra.id != undefined) {
                        if (parseInt($scope.compra.objTipoCompra.id) == 3) {
                            return true;
                        }
                    }

                }
                return false;
            }

            $scope.esrec = function () {
                if ($scope.compra.objTipoFactura != null && $scope.compra.objTipoFactura != undefined) {
                    if (+$scope.compra.objTipoFactura.id == 5) {
                        $scope.$broadcast('angucomplete-alt:changeInput', 'txtNit', { nit: 'CF', proveedor: '' });
                        $scope.compra.serie = 'REC';
                    } else {
                        if ($scope.compra.serie != null && $scope.compra.serie !== undefined) {
                            if ($scope.compra.serie.trim() == 'REC') {
                                $scope.compra.serie = undefined;
                            }
                        }
                        if ($scope.compra.nit != null && $scope.compra.nit !== undefined) {
                            if ($scope.compra.nit.toUpperCase().trim() == 'CF') {
                                $scope.$broadcast('angucomplete-alt:clearInput', 'txtNit');
                                $scope.compra.proveedor = undefined;
                            }
                        }
                    }
                }
            };

            function calcIDP(genidp) {
                if (genidp) {
                    const galones = $scope.compra.galones != null && $scope.compra.galones != undefined ? parseFloat($scope.compra.galones) : 0.00;
                    const impuesto = $scope.compra.objTipoCombustible.impuesto != null && $scope.compra.objTipoCombustible.impuesto != undefined ? parseFloat($scope.compra.objTipoCombustible.impuesto) : 0.00;
                    let monto = 0.00;
                    monto = $scope.compra.objTipoCombustible.id == 2 ? (galones * 0.9) * impuesto : galones * impuesto;
                    //console.log(galones); console.log(impuesto); console.log((galones * impuesto).toFixed(2));
                    return monto.toFixed(2);
                }
                return 0.00;
            }

            $scope.calcIVA = function (obj) {
                var total = 0.00, noafecto = 0.00, subtotal = 0.00, genidp = esCombustible(), idp = 0.00, exento = 0.00, isr = 0.00;
                $scope.compra.idp = calcIDP(genidp);
                if (obj.objTipoFactura.generaiva && obj.totfact != null && obj.totfact != undefined && obj.objTipoCompra.id != 5) {
                    if (periodoIva) {
                        total = parseFloat(parseFloat($scope.compra.totfact).toFixed(2));
                        //console.log('TOTAL = ' + total);
                        noafecto = parseFloat(parseFloat($scope.compra.noafecto).toFixed(2));
                        //console.log('NO AFECTO = ' + noafecto);
                        idp = parseFloat(parseFloat($scope.compra.idp).toFixed(2));
                        //console.log('IDP = ' + idp);
                        isr = parseFloat(parseFloat($scope.compra.isr).toFixed(2));
                        //console.log('ISR = ' + isr);
                        exento = idp + noafecto;
                        //console.log('EXENTO = ' + exento);
                        subtotal = parseFloat((total - exento).toFixed(2));
                        //console.log('SUBTOTAL = ' + subtotal);
                        $scope.compra.subtotal = parseFloat(subtotal / 1.12).toFixed(2);
                        $scope.compra.iva = parseFloat($scope.compra.subtotal * 0.12).toFixed(2);
                    } else {
                        $scope.periodoCerrado = true;
                        toaster.pop({ type: 'warning', title: 'Periodo de IVA', body: 'Periodo de IVA cerrado, no se puede modificar ni calcular el IVA', timeout: 7000 });
                    }
                } else {
                    total = parseFloat(parseFloat($scope.compra.totfact).toFixed(2));
                    noafecto = parseFloat(parseFloat($scope.compra.noafecto).toFixed(2));
                    idp = parseFloat(parseFloat($scope.compra.idp).toFixed(2));
                    // subtotal = total;
                    $scope.compra.subtotal = total;
                    $scope.compra.iva = 0.00;
                }
            };

            $scope.calcISR = function () {
                if (+$scope.compra.retenerisr == 1) {
                    var subtot = parseFloat($scope.compra.subtotal);
                    if (subtot > 0) {
                        reembolsoSrvc.calculaISR({ subtotal: subtot }).then(function (d) {
                            $scope.compra.isr = parseFloat(d.isr).toFixed(2);
                        });
                    } else {
                        $scope.compra.isr = '0.00';
                    }
                } else {
                    $scope.compra.isr = '0.00';
                }
            };

            $scope.revisada = function (obj) {
                $confirm({ text: '¿Seguro(a) de marcar como "revisada" la compra ' + obj.serie + '-' + obj.documento + '?', title: 'Marcar como revisada', ok: 'Sí', cancel: 'No' }).then(function () {
                    reembolsoSrvc.setRevisada(obj.id).then(function () {
                        $scope.getDetReem($scope.reembolso.id);
                    });
                });
            };

            $scope.setMesIva = function (fing) {
                if (fing != null && fing != undefined) {
                    $scope.compra.mesiva = (moment(fing).month() + 1);
                } else {
                    $scope.compra.mesiva = undefined;
                }
            };

            $scope.ctasGastoProv = [];

            $scope.nitSelected = function (item) {
                if (item != null && item != undefined) {
                    //console.log('TIPO = ', typeof item.originalObject);
                    switch (typeof item.originalObject) {
                        case 'string':
                            $scope.compra.nit = item.originalObject;
                            if (!$scope.compra.proveedor) {
                                $scope.compra.proveedor = undefined;
                            }
                            if (!$scope.ctasGastoProv) {
                                $scope.ctasGastoProv = [];
                            }
                            break;
                        case 'object':
                            $scope.compra.nit = item.originalObject.nit;
                            $scope.compra.proveedor = item.originalObject.proveedor;
                            proveedorSrvc.getProveedorByNit($scope.compra.nit).then(function (d) {
                                prov = { id: 0, concepto: null, retensionisr: 0 };
                                if (d.length > 0) { prov = d[0]; }
                                if ($scope.compra.conceptomayor != null && $scope.compra.conceptomayor != undefined) {
                                    if ($scope.compra.conceptomayor.length == 0) { $scope.compra.conceptomayor = prov.concepto; }
                                }

                                $scope.compra.retenerisr = $scope.compra.id == null || $scope.compra.id == undefined ? parseInt(prov.retensionisr) : $scope.compra.retenerisr;
                                if (+prov.id > 0) {
                                    proveedorSrvc.getLstCuentasCont(+prov.id, +$scope.reembolso.idempresa).then(function (lstctas) {
                                        $scope.ctasGastoProv = lstctas;
                                    });
                                }
                            });
                            break;
                    }
                }
            };

            $scope.getCompra = function (obj, evento, subir) {
                $scope.creador_compra = undefined;
                $scope.ultimo_compra = undefined;
                reembolsoSrvc.getCompra(obj.id).then(function (d) {
                    $scope.compra = procDataCompras(d)[0];
                    authSrvc.getPerfil($scope.compra.idusuario).then((usr) => { $scope.creador_compra = usr[0].iniciales });
                    if ($scope.compra.ultusuario > 0) {
                        authSrvc.getPerfil($scope.compra.ultusuario).then((usr) => { $scope.ultimo_compra = usr[0].iniciales });
                    }
                    $scope.compra.objTipoFactura = $filter('getById')($scope.tiposfactura, $scope.compra.idtipofactura);
                    $scope.compra.objTipoCompra = $filter('getById')($scope.tiposcompra, $scope.compra.idtipocompra);
                    $scope.compra.objTipoCombustible = $filter('getById')($scope.combustibles, $scope.compra.idtipocombustible);
                    $scope.idsubtipogasto = +$scope.idsubtipogasto != 0 ? $scope.idsubtipogasto : undefined;
                    $scope.$broadcast('angucomplete-alt:changeInput', 'txtNit', { nit: $scope.compra.nit, proveedor: $scope.compra.proveedor });
                    $scope.comprastr = $scope.compra.proveedor + ', ' + $scope.compra.serie + ' '
                        + $scope.compra.documento + ', ' + $scope.compra.simbolo + ' ' + $scope.compra.totfact;
                    $scope.loadUnidadesProyecto($scope.compra.idproyecto);
                    if (!subir) { goTop(); }
                });
            };

            $scope.existeProveedor = function (nit, nombre) {
                obj = { nit: nit, nombre: nombre };
                reembolsoSrvc.editRow(obj, 'existeprov');
                return 0;
            };

            function execUpdate(obj, op) {
                //console.log(obj); return;
                reembolsoSrvc.editRow(obj, op).then(function (d) {
                    $scope.getDetReem($scope.reembolso.id);
                    $scope.getCompra({ id: parseInt(d.lastid) });
                });
            }

            function getCuentaGastoProv(obj, op) {
                if ($scope.permiso.m) {
                    switch (true) {
                        case $scope.ctasGastoProv.length == 0:
                            obj.ctagastoprov = 0;
                            execUpdate(obj, op);
                            break;
                        case $scope.ctasGastoProv.length == 1:
                            obj.ctagastoprov = parseInt($scope.ctasGastoProv[0].idcuentac);
                            execUpdate(obj, op);
                            break;
                        case $scope.ctasGastoProv.length > 1:
                            var modalInstance = $uibModal.open({
                                animation: true,
                                templateUrl: 'modalSelectCtaGastoProvReem.html',
                                controller: 'ModalCtasGastoProvReemCtrl',
                                resolve: {
                                    lstctasgasto: function () { return $scope.ctasGastoProv; }
                                }
                            });

                            modalInstance.result.then(function (selectedItem) {
                                obj.ctagastoprov = selectedItem.idcuentac;
                                execUpdate(obj, op);
                            }, function () { idcta = 0; });
                            break;
                    }
                } else {
                    switch (true) {
                        case $scope.ctasGastoProv.length == 0:
                            obj.ctagastoprov = 0;
                            execUpdate(obj, op);
                            break;
                        default:
                            obj.ctagastoprov = parseInt($scope.ctasGastoProv[0].idcuentac);
                            execUpdate(obj, op);
                            break;
                    }
                }
            }

            $scope.$watch('compra.fechaingreso', function (newValue, oldValue) {
                var fecha = newValue;
                if (angular.isDate(fecha)) {
                    if (fecha.getFullYear() >= 2000) {
                        fecha = moment(fecha).format('YYYY-MM-DD');
                        periodoContableSrvc.validaFecha(fecha).then(function (d) {
                            var fechaValida = parseInt(d.valida) === 1;
                            if (!fechaValida) {
                                $scope.periodoCerrado = true;
                                toaster.pop({
                                    type: 'error', title: 'Fecha de ingreso es inválida.',
                                    body: 'No está dentro de ningún período contable abierto.', timeout: 7000
                                });
                            } else {
                                $scope.periodoCerrado = false;
                            }
                        });
                        // revisar si el periodo de iva esta abierto
                        periodoIvaSrvc.validaFecha(fecha).then(d => {
                            periodoIva = parseInt(d.valida) === 1;
                            $scope.periodoCerrado = +periodoIva === 0 && $scope.laCompra.totfact > 0 ? $scope.calcular() : false;
                        });
                    } else {
                        $scope.periodoCerrado = true;
                    }
                }
            });

            $scope.$watch('compra.fechafactura', function (newValue, oldValue) {
                var fecha = newValue;
                if (angular.isDate(fecha)) {
                    if (fecha.getFullYear() >= 2000) {
                        fecha = moment(fecha).format('YYYY-MM-DD');
                        periodoContableSrvc.validaFecha(fecha).then(function (d) {
                            var fechaValida = parseInt(d.valida) === 1;
                            if (!fechaValida) {
                                $scope.periodoCerrado = true;
                                toaster.pop({
                                    type: 'error', title: 'Fecha de ingreso es inválida.',
                                    body: 'No está dentro de ningún período contable abierto.', timeout: 7000
                                });
                            } else {
                                $scope.periodoCerrado = false;
                            }
                        });
                        // revisar si el periodo de iva esta abierto
                        periodoIvaSrvc.validaFechaFactura(fecha).then(d => {
                            periodoIva = parseInt(d.valida) === 1;
                            $scope.periodoCerrado = +periodoIva === 0 && $scope.laCompra.totfact > 0 ? $scope.calcular() : false;
                        });
                    }
                    $scope.periodoCerrado = true;
                }
            });

            $scope.ingresoDocumento = function () {
                $scope.chkExisteCompra(prov);
            }

            $scope.chkExisteCompra = function (prov) {
                //console.log($scope.laCompra); return;
                var params = { idproveedor: 0, nit: '', serie: '', documento: 0 };
                if (prov != null && prov != undefined) {
                    params.idproveedor = prov.id;
                    params.nit = prov.nit != null && prov.nit != undefined ? prov.nit.trim() : '';
                }

                if ($scope.compra.serie != null && $scope.compra.serie != undefined) { params.serie = $scope.compra.serie.trim(); }

                if ($scope.compra.documento != null && $scope.compra.documento != undefined) { params.documento = +$scope.compra.documento; }

                if (params.documento > 0) {
                    compraSrvc.existeCompra(params).then(function (d) {
                        if (+d.existe == 1) {
                            var mensaje = 'La factura ' + d.serie + '-' + d.documento + ' del proveedor ' + d.proveedor + ' (' + d.nit + ') ';
                            mensaje += 'ya existe en la empresa ' + d.empresa + ' (' + d.abreviaempresa + '). Favor revisar.';
                            toaster.pop({
                                type: 'error', title: 'Esta factura ya existe',
                                body: mensaje, timeout: 5000
                            });
                            return;
                        }
                    });
                }
            };

            $scope.addCompra = function (obj) {
                obj.idreembolso = parseInt($scope.reembolso.id);
                obj.idtipofactura = parseInt(obj.objTipoFactura.id);
                obj.fechaingresostr = moment(obj.fechaingreso).format('YYYY-MM-DD');
                obj.fechafacturastr = moment(obj.fechafactura).format('YYYY-MM-DD');
                obj.idtipocompra = parseInt(obj.objTipoCompra.id);
                obj.idtipocombustible = obj.objTipoCombustible != null && obj.objTipoCombustible != undefined ? (obj.objTipoCombustible.id != null && obj.objTipoCombustible.id != undefined ? parseInt(obj.objTipoCombustible.id) : 0) : 0;
                obj.retenerisr = obj.retenerisr != null && obj.retenerisr != undefined ? obj.retenerisr : 0;
                obj.ordentrabajo = $scope.reembolso.ordentrabajo;
                obj.idusuario = $scope.uid;
                $scope.existeProveedor(obj.nit, obj.proveedor);
                getCuentaGastoProv(obj, 'cd');
                /*
                reembolsoSrvc.editRow(obj, 'cd').then(function(d){
                    $scope.getDetReem($scope.reembolso.id);
                    $scope.getCompra({id: parseInt(d.lastid)});
                });
                */
            };

            $scope.updCompra = function (obj) {
                $scope.preingresada = false;
                obj.idtipofactura = parseInt(obj.objTipoFactura.id);
                obj.fechaingresostr = moment(obj.fechaingreso).format('YYYY-MM-DD');
                obj.fechafacturastr = moment(obj.fechafactura).format('YYYY-MM-DD');
                obj.idtipocompra = parseInt(obj.objTipoCompra.id);
                obj.ordentrabajo = $scope.reembolso.ordentrabajo;
                obj.idtipocombustible = obj.objTipoCombustible != null && obj.objTipoCombustible != undefined ? (obj.objTipoCombustible.id != null && obj.objTipoCombustible.id != undefined ? parseInt(obj.objTipoCombustible.id) : 0) : 0;
                obj.retenerisr = obj.retenerisr != null && obj.retenerisr != undefined ? obj.retenerisr : 0;
                obj.idusuario = $scope.uid;
                $scope.existeProveedor(obj.nit, obj.proveedor);
                getCuentaGastoProv(obj, 'ud');
                /*
                reembolsoSrvc.editRow(obj, 'ud').then(function(){
                    $scope.getDetReem($scope.reembolso.id);
                });
                */
            };

            $scope.delCompra = function (obj) {
                $confirm({
                    text: '¿Seguro(a) de eliminar esta compra? (También se eliminará su detalle contable)',
                    title: 'Eliminar compra', ok: 'Sí', cancel: 'No'
                }).then(function () {
                    reembolsoSrvc.editRow({ id: obj.id, origen: $scope.origen }, 'dd').then(function () {
                        $scope.getDetReem($scope.reembolso.id);
                        $scope.resetCompra();
                    });
                });
            };

            $scope.selectCuentaC = function (busqueda) { $scope.detcont.objCuenta = busqueda == '' ? null : $filter('getByCodCta')($scope.cuentasc, busqueda); };

            $scope.zeroDebe = function (valor) { $scope.detcont.debe = parseFloat(valor) > 0 ? 0.0 : $scope.detcont.debe; };

            $scope.zeroHaber = function (valor) {
                valor = parseFloat(parseFloat(valor).toFixed(2));
                var total = parseFloat(parseFloat($scope.compra.totfact).toFixed(2));
                var iva = parseFloat(parseFloat($scope.compra.iva).toFixed(2));
                var subtot = parseFloat((total - iva).toFixed(2));
                //console.log('Debe = ' + valor + '; Subtotal = ' + subtot);
                //$scope.detcont.debe = subtot;
                if (valor > subtot) {
                    toaster.pop({
                        type: 'error', title: 'Error en el monto del debe.',
                        body: 'El monto no puede ser mayor a ' + $filter('number')(subtot, 2) + ' de la factura.', timeout: 7000
                    });
                    $scope.detcont.debe = null;
                }
                $scope.detcont.haber = parseFloat(valor) > 0 ? 0.0 : $scope.detcont.haber;
            };

            $scope.addDetCont = function (obj) {
                obj.idorigen = $scope.compra.id;
                obj.origen = $scope.origen;
                obj.idcuenta = obj.objCuenta.id;
                obj.activada = 0;
                obj.idusuario = $scope.uid;
                //console.log(obj); return;
                detContSrvc.editRow(obj, 'c').then(function () {
                    $scope.rowFacturaExpanded({ id: obj.idorigen });
                    $scope.detcont = { debe: 0.00, haber: 0.00 };
                });
            };

            $scope.updDetCont = function (obj) {
                var modalInstance = $uibModal.open({
                    animation: true,
                    templateUrl: 'modalUpdDetCont.html',
                    // controlador en venta
                    controller: 'ModalUpdDetContCtrl',
                    resolve: {
                        detalle: function () { return obj; },
                        idempresa: function () { return +$scope.reembolso.idempresa; },
                        idusuario: function () { return $scope.uid; }
                    }
                });

                modalInstance.result.then(function () {
                    $scope.rowFacturaExpanded({ id: obj.idorigen });
                    $scope.detcont = { debe: 0.00, haber: 0.00 };
                }, function () {
                    $scope.rowFacturaExpanded({ id: obj.idorigen });
                    $scope.detcont = { debe: 0.00, haber: 0.00 };
                });
            };

            $scope.delDetCont = function (obj) {
                //console.log(obj); return;
                $confirm({
                    text: '¿Seguro(a) de eliminar esta cuenta?',
                    title: 'Eliminar cuenta', ok: 'Sí', cancel: 'No'
                }).then(function () {
                    detContSrvc.editRow({ id: obj.id, idusuario: $scope.uid }, 'd').then(function () {
                        $scope.rowFacturaExpanded({ id: obj.idorigen });
                        $scope.detcont = { debe: 0.00, haber: 0.00 };
                    });
                });
            };

            $scope.rowFacturaExpanded = function (obj) {
                $scope.getCompra({ id: obj.id }, null, true);
                detContSrvc.lstDetalleCont($scope.origen, obj.id).then(function (d) {
                    var indice = 0;
                    for (var i = 0; i < $scope.compras.length; i++) {
                        if (parseInt($scope.compras[i].id) == parseInt(obj.id)) {
                            indice = i;
                            break;
                        }
                    }
                    //console.log(d);
                    $scope.compras[indice].detcont = d;
                    //console.log($scope.compras[indice]);
                    $scope.detcont = { debe: 0.00, haber: 0.00 };
                });
            };

            $scope.closeReembolso = function (obj) {
                //console.log(obj);
                var modalInstance = $uibModal.open({
                    animation: true,
                    templateUrl: 'modalCierreReembolso.html',
                    controller: 'ModalCierreReembolsoCtrl',
                    resolve: {
                        fecIni: function () { return obj.finicio }
                    }
                });

                modalInstance.result.then(function (fechacierre) {
                    obj.ffinstr = moment(fechacierre).format('YYYY-MM-DD');
                    reembolsoSrvc.editRow(obj, 'cierre').then(function () {
                        $scope.getLstReembolsos();
                        $scope.getReembolso(obj.id);
                    });
                }, function () { return 0; });
            };

            $scope.genChequeReembolso = function (obj) {
                //console.log(obj);
                var modalInstance = $uibModal.open({
                    animation: true,
                    templateUrl: 'modalGenChequeReembolso.html',
                    controller: 'ModalGenChequeReembolsoCtrl',
                    resolve: {
                        lsttipotrans: function () { return $scope.tiposmov; },
                        lstbancos: function () { return $scope.bancos; }
                    }
                });

                modalInstance.result.then(function (seleccionados) {
                    obj.objBanco = seleccionados[0];
                    obj.tipotrans = seleccionados[1].abreviatura;
                    obj.numero = seleccionados[2].numero;
                    obj.fechatrans = seleccionados[2].fechatrans;
                    obj.tipoMonto = seleccionados[3].tipo;
                    obj.monto = seleccionados[3].monto;
                    reembolsoSrvc.editRow(obj, 'gentranban').then(function () {
                        $scope.getLstReembolsos();
                        $scope.getReembolso(obj.id);
                    });
                }, function () { return 0; });
            };

            $scope.reabrirCC = function (obj) {
                obj.userid = $scope.uid;
                $confirm({ text: '¿Seguro(a) de abrir nuevamente?', title: 'Reabrir CC/REE No. ' + $filter('padNumber')(+obj.id, 5), ok: 'Sí', cancel: 'No' }).then(function () {
                    reembolsoSrvc.reaperturar(obj).then(function () {
                        $scope.getLstReembolsos();
                        $scope.getReembolso(+obj.id);
                    });
                });
            };

            $scope.goToTranBan = function (idtranban, origen) {
                //console.log('IdTranBan = ' + idtranban + ' - Origen = ' + origen); 
                //return;
                if (origen == 1) {
                    localStorageSrvc.set('idtranban', idtranban);
                    $location.path('tranbanc');
                }
            };

            $scope.printVersion = function () {
                reembolsoSrvc.toPrint($scope.reembolso.id).then(function (d) {
                    $scope.dataToPrint = d;
                    $scope.total = { debe: 0.00, haber: 0.00 };
                    var tmp = [];
                    for (var i = 0; i < d.length; i++) {
                        tmp = d[i].detcont;
                        for (var j = 0; j < tmp.length; j++) {
                            if (tmp[j].desccuentacont.toUpperCase().indexOf('TOTAL --->') == -1) {
                                $scope.total.debe += parseFloat(tmp[j].debe);
                                $scope.total.haber += parseFloat(tmp[j].haber);
                            }
                        }
                    }
                    $scope.total.debe = parseFloat($scope.total.debe.toFixed(2));
                    $scope.total.haber = parseFloat($scope.total.haber.toFixed(2));
                    PrintElem('#toPrint', 'Reembolso');
                });
            };

            $scope.verCodigoAprobacion = reembolso => {
                $uibModal.open({
                    animation: true,
                    templateUrl: 'modalCodigoAprobacion.html',
                    controller: 'ModalCodigoAprobacionCtrl',
                    resolve: {
                        reembolso: reembolso
                    }
                });
            }

            $scope.verNotasDenegada = reembolso => {
                $uibModal.open({
                    animation: true,
                    templateUrl: 'modalRazonDenegada.html',
                    controller: 'ModalRazonDenegadaCtrl',
                    resolve: {
                        reembolso: reembolso
                    }
                });
            }


            $scope.resetReeAdjunot = () => $scope.remAdjunto = { idreembolso: undefined, ubicacion: undefined };

            $scope.resetReeAdjunot();

            $scope.upload = () => {
                const file = $scope.file;
                console.log(file);
                if (file) {
                    Upload.upload({
                        url: 'php/upload.php',
                        method: 'POST',
                        file: file,
                        sendFieldsAs: 'form',
                        fields: {
                            directorio: '../reem_adjunto/',
                            prefijo: 'Reem_' + $scope.reembolso.id + '_'
                        }
                    }).then(() => {
                        $scope.file = null;
                        $scope.progressPercentage = 0;
                    },
                        () => { },
                        (evt) => $scope.progressPercentage = parseInt(100.0 * evt.loaded / evt.total)
                    );
                }
            };

            $scope.addRemAdjunto = (reemadjunto) => {
                $scope.upload();
                reemadjunto.idusuario = $scope.uid;
                reemadjunto.idreembolso = $scope.reembolso.id;
                reemadjunto.ubicacion = "reem_adjunto/" + 'Reem_' + reemadjunto.idreembolso + '_' + $filter('textCleaner')($scope.file.name);
                reembolsoSrvc.editRow(reemadjunto, 'aareem').then(d => {
                    toaster.pop({ type: d.tipo, title: 'Archivo adjunto', body: d.mensaje, timeout: 5000 });
                    $scope.loadOTAdjuntos($scope.reembolso.id);
                });
            };

            $scope.loadOTAdjuntos = (id) => {
                id = id > 0 ? id : $scope.reembolso.id;
                reembolsoSrvc.lstReemAdjuntos(id).then((d) => $scope.lstremadjuntos = d);
            };

            $scope.printAprobacion = id => {
                jsReportSrvc.getPDFReport('BJfYiGkCWx', { idreembolso: id }).then((pdf) => $window.open(pdf))
            }

            $scope.printPendientes = function () {
                var modalInstance = $uibModal.open({
                    animation: true,
                    templateUrl: 'modalPrintPendientes.html',
                    controller: 'ModalPrintPendintesCtrl',
                    windowClass: 'app-modal-window',
                    resolve: { idempresa: function () { return +$scope.reembolso.idempresa; } }
                });

                modalInstance.result.then(function () { return 0; }, function () { return 0; });
            };

            $scope.delRemAdjunto = (id) => {
                $confirm({ text: '¿Seguro(a) de eliminar este archivo adjunto?', title: 'Eliminar archivo adjunto', ok: 'Sí', cancel: 'No' }).then(() => {
                    reembolsoSrvc.editRow({ id: id }, 'dareem').then(d => {
                        toaster.pop({ type: d.tipo, title: 'Archivo adjunto', body: d.mensaje, timeout: 5000 });
                        $scope.loadOTAdjuntos($scope.reembolso.id);
                    });
                });
            }

            $scope.printSinCtaDeLiquidacion = function () {
                var modalInstance = $uibModal.open({
                    animation: true,
                    templateUrl: 'modalPrintSinLiquida.html',
                    controller: 'ModalPrintSinLiquidaCtrl',
                    windowClass: 'app-modal-window'
                });

                modalInstance.result.then(function () { return 0; }, function () { return 0; });
            };

            $scope.comprasColDef = [
                {
                    columnHeaderDisplayName: 'No.',
                    template: '<div ng-class="{' + "'compra-pendiente':+item.revisada == 0, 'compra-revisada':+item.revisada == 1" + '}" style="text-align: center; font-weight: bold;">{{item.correlativo | number:0}}</div>'
                },
                {
                    columnHeaderDisplayName: 'Tipo',
                    template: '<div ng-class="{' + "'compra-pendiente':+item.revisada == 0, 'compra-revisada':+item.revisada == 1" + '}">{{item.tipofactura}}</div>',
                    sortKey: 'tipofactura'
                },
                {
                    columnHeaderDisplayName: 'Proveedor',
                    template: '<div ng-class="{' + "'compra-pendiente':+item.revisada == 0, 'compra-revisada':+item.revisada == 1" + '}">{{item.proveedor}}</div>',
                    sortKey: 'proveedor'
                },
                {
                    columnHeaderDisplayName: 'N.I.T.',
                    template: '<div class="text-right" ng-class="{' + "'compra-pendiente':+item.revisada == 0, 'compra-revisada':+item.revisada == 1" + '}">{{item.nit}}</div>',
                    sortKey: 'nit'
                },
                {
                    columnHeaderDisplayName: 'Documento',
                    template: '<div class="text-right" ng-class="{' + "'compra-pendiente':+item.revisada == 0, 'compra-revisada':+item.revisada == 1" + '}">{{item.serie}}&nbsp;{{item.documento}}</div>',
                    sortKey: 'documento'
                },
                {
                    columnHeaderDisplayName: 'Fecha de Ingreso',
                    template: '<div ng-class="{' + "'compra-pendiente':+item.revisada == 0, 'compra-revisada':+item.revisada == 1" + '}">{{item.fechaingreso | date:"dd/MM/yyyy"}}</div>',
                    sortKey: 'fechaingreso'
                },
                {
                    columnHeaderDisplayName: 'Fecha de factura',
                    template: '<div ng-class="{' + "'compra-pendiente':+item.revisada == 0, 'compra-revisada':+item.revisada == 1" + '}">{{item.fechafactura | date:"dd/MM/yyyy"}}</div>',
                    sortKey: 'fechafactura'
                },
                {
                    columnHeaderDisplayName: 'Tipo de compra',
                    template: '<div ng-class="{' + "'compra-pendiente':+item.revisada == 0, 'compra-revisada':+item.revisada == 1" + '}">{{item.tipocompra}}</div>',
                    sortKey: 'tipocompra'
                },
                {
                    columnHeaderDisplayName: 'Total',
                    template: '<div class="text-right" ng-class="{' + "'compra-pendiente':+item.revisada == 0, 'compra-revisada':+item.revisada == 1" + '}">{{item.simbolo}}&nbsp;{{item.totfact | number:2}}</div>',
                    sortKey: 'totfact'
                }

            ];

            $scope.modISR = function (agregar) {
                if (agregar) {
                    $scope.compra.isr = (+$scope.compra.isr + 0.01).toFixed(2);
                } else {
                    $scope.compra.isr = (+$scope.compra.isr - 0.01).toFixed(2);
                }

                var suma = agregar ? 0 : 1;

                reembolsoSrvc.modificarISR($scope.compra.id, $scope.compra.isr, $scope.compra.idempresa, suma, $scope.compra.idreembolso).then(function (d) {
                    $scope.rowFacturaExpanded($scope.compra);
                    toaster.pop({
                        type: d.tipo, title: 'Modificación de ISR.',
                        body: d.mensaje, timeout: 9000
                    });
                });
            }

            $scope.modRIVA = function (agregar) {
                if (agregar) {
                    $scope.compra.retiva = +(+$scope.compra.retiva + 0.01).toFixed(2);
                } else {
                    $scope.compra.retiva = +(+$scope.compra.retiva - 0.01).toFixed(2);
                }

                var suma = agregar ? 0 : 1;

                reembolsoSrvc.modificarRIVA($scope.compra.id, $scope.compra.retiva, $scope.compra.idempresa, suma, $scope.compra.idreembolso).then(function (d) {
                    $scope.rowFacturaExpanded($scope.compra);
                    toaster.pop({
                        type: d.tipo, title: 'Modificación de retención de IVA.',
                        body: d.mensaje, timeout: 9000
                    });
                });
            }

            $scope.fillCompra = compra => {
                if (compra) {
                $scope.preingresada = true;

                compra.objTipoFactura = $filter('getById')($scope.tiposfactura, compra.idtipofactura);
                compra.objTipoCompra = $filter('getById')($scope.tiposcompra, 1);
                compra.documento = +compra.documento;
                compra.idproyecto = $scope.reembolso.idproyecto > 0 ? $scope.reembolso.idproyecto : null;
                compra.fechaingreso = moment(compra.fechaingreso).toDate();
                compra.fechafactura = moment(compra.fechafactura).toDate();
                compra.mesiva = +compra.mesiva;
                compra.totfact = +compra.totfact;
                compra.subtotal = +compra.subtotal;
                compra.iva = +compra.iva;
                compra.idp = +0;
                compra.noafecto = +0;
                compra.retiva = +0;
                compra.isr = +0;
                compra.idreembolso = $scope.reembolso.id;
                compra.galones = 0;

                $scope.$broadcast('angucomplete-alt:changeInput', 'txtNit', { nit: compra.nit, proveedor: compra.proveedor });
                $scope.compra = compra;

                toaster.pop({type: 'info', title: 'Compra automatica', body: 'Favor revisar que los campos esten correctos y seleccionar proyecto y sub-tipo de gasto', timeout: 9000});
                } else {
                    $scope.preingresada = false;
                    $scope.resetCompra();
                    $scope.compra_pendiente = null;
                    if ($scope.frmCompra) {
                        $scope.frmCompra.$setPristine();
                        $scope.frmCompra.$setUntouched();
                    }
                }
            }
        }]);

    //------------------------------------------------------------------------------------------------------------------------------------------------//
    reembolsoctrl.controller('ModalCierreReembolsoCtrl', ['$scope', '$uibModalInstance', 'toaster', 'fecIni', function ($scope, $uibModalInstance, toaster, fecIni) {
        $scope.fcierre = moment().toDate();

        $scope.ok = function () {
            if (moment($scope.fcierre).isValid() && moment($scope.fcierre).isAfter(fecIni)) {
                $uibModalInstance.close($scope.fcierre);
            } else {
                toaster.pop({ type: 'error', title: 'Error en la fecha de cierre.', body: 'Favor seleccionar una fecha de cierre válida', timeout: 7000 });
            }
        };

        $scope.cancel = function () {
            $uibModalInstance.dismiss('cancel');
        };
    }]);
    //------------------------------------------------------------------------------------------------------------------------------------------------//
    reembolsoctrl.controller('ModalGenChequeReembolsoCtrl', ['$scope', '$uibModalInstance', 'toaster', 'bancoSrvc', 'lsttipotrans', 'lstbancos', function ($scope, $uibModalInstance, toaster, bancoSrvc, lsttipotrans, lstbancos) {
        $scope.tipostrans = lsttipotrans;
        $scope.bancos = lstbancos;
        $scope.numerotranban = 0;
        $scope.fechatrans = moment().toDate();
        $scope.selectedBanco = {};
        $scope.selectedTipoMov = {};
        $scope.monto = undefined;
        $scope.selTipoMonto = 1;
        $scope.reqMonto = false;

        $scope.resetParams = function () {
            $scope.selectedTipoMov = {};
            $scope.numerotranban = 0;
            $scope.fechatrans = moment().toDate();
            $scope.monto = undefined;
            $scope.selTipoMonto = 1;
        };

        $scope.$watch('selTipoMonto', function (newVal, oldVal) {
            if (newVal == 1) {
                actulizarRequerridos(1);
            } else if (newVal == 2) {
                actulizarRequerridos(2);
            }
        });


        function actulizarRequerridos(campo) {
            switch (campo) {
                case 1:
                    $scope.reqMonto = false;
                    break;
                case 2:
                    $scope.reqMonto = true;
                    break;
            }
        }

        $scope.$watch('monto', function (newVal, oldVal) {
            if ($scope.reqMonto && newVal != undefined) {
                $scope.reqMonto = false;
            }
        });

        $scope.getNumCheque = function (tipoTran) {
            if ($scope.selectedBanco.id != null && $scope.selectedBanco.id != undefined) {
                if ($scope.selectedTipoMov.abreviatura === 'C') {
                    bancoSrvc.getCorrelativoBco(parseInt($scope.selectedBanco.id)).then(function (c) { $scope.numerotranban = parseInt(c[0].correlativo) });
                    $scope.revisaExistencia();
                } else {
                    $scope.numerotranban = 0;
                }
            }
        };

        $scope.revisaExistencia = function () {
            if ($scope.selectedBanco.id != null && $scope.selectedBanco.id != undefined) {
                if ($scope.selectedTipoMov.abreviatura != null && $scope.selectedTipoMov.abreviatura != undefined) {
                    bancoSrvc.checkTranExists(parseInt($scope.selectedBanco.id), $scope.selectedTipoMov.abreviatura, $scope.numerotranban).then(function (e) {
                        var existe = parseInt(e.existe) == 1;
                        if (existe) {
                            toaster.pop({
                                type: 'error', title: 'Cheque existente.',
                                body: 'La transacción No. ' + $scope.numerotranban + ' ya existe en el banco ' + $scope.selectedBanco.bancomoneda + '.',
                                timeout: 7000
                            });
                            $scope.numerotranban = 0;
                        }
                    });
                } else {
                    $scope.numerotranban = 0;
                }
            }
        };

        $scope.ok = function () {
            $scope.seleccionados = [];
            $scope.seleccionados.push($scope.selectedBanco);
            $scope.seleccionados.push($scope.selectedTipoMov);
            $scope.seleccionados.push({ numero: parseInt($scope.numerotranban), fechatrans: moment($scope.fechatrans).format('YYYY-MM-DD') });
            $scope.seleccionados.push({ tipo: $scope.selTipoMonto, monto: $scope.monto });

            if ($scope.selectedTipoMov.abreviatura == 'B') {
                if (parseInt($scope.numerotranban) > 0) {
                    $uibModalInstance.close($scope.seleccionados);
                } else {
                    toaster.pop({ type: 'error', title: 'Datos insuficientes.', body: 'Favor ingresar el número de la nota de débito.', timeout: 7000 });
                }
            } else {
                $uibModalInstance.close($scope.seleccionados);
            }
        };

        $scope.cancel = function () {
            $uibModalInstance.dismiss('cancel');
        };
    }]);
    //------------------------------------------------------------------------------------------------------------------------------------------------//
    reembolsoctrl.controller('ModalCtasGastoProvReemCtrl', ['$scope', '$uibModalInstance', 'lstctasgasto', function ($scope, $uibModalInstance, lstctasgasto) {
        $scope.lasCtasGasto = lstctasgasto;
        $scope.selectedCta = [];

        $scope.ok = function () {
            $uibModalInstance.close($scope.selectedCta[0]);
        };

        $scope.cancel = function () {
            $uibModalInstance.dismiss('cancel');
        };
    }]);

    reembolsoctrl.controller('ModalCodigoAprobacionCtrl', ['$scope', '$uibModalInstance', 'reembolso', function ($scope, $uibModalInstance, reembolso) {
        $scope.codigoAprobacion = reembolso.codigo_aprobacion;

        $scope.cancel = function () {
            $uibModalInstance.dismiss('cancel');
        }
    }]);
    //------------------------------------------------------------------------------------------------------------------------------------------------//
    // reembolsoctrl.controller('ModalUpdDetContCtrl', ['$scope', '$uibModalInstance', 'detalle', 'cuentacSrvc', 'idempresa', 'detContSrvc', '$confirm', function ($scope, $uibModalInstance, detalle, cuentacSrvc, idempresa, detContSrvc, $confirm) {
    //     //$scope.detcont = detalle;
    //     $scope.cuentas = [];

    //     //console.log($scope.detcont);

    //     cuentacSrvc.getByTipo(idempresa, 0).then(function (d) {
    //         $scope.cuentas = d;
    //         $scope.detcont = detalle;
    //     });

    //     $scope.ok = function () { $uibModalInstance.close(); };
    //     $scope.cancel = function () { $uibModalInstance.dismiss('cancel'); };

    //     $scope.zeroDebe = function (valor) { $scope.detcont.debe = parseFloat(valor) > 0 ? 0.0 : $scope.detcont.debe; };
    //     $scope.zeroHaber = function (valor) { $scope.detcont.haber = parseFloat(valor) > 0 ? 0.0 : $scope.detcont.haber; };

    //     $scope.actualizar = function (obj) {
    //         $confirm({ text: '¿Seguro(a) de guardar los cambios?', title: 'Modificar detalle contable', ok: 'Sí', cancel: 'No' }).then(function () {
    //             detContSrvc.editRow(obj, 'u').then(function () { $scope.ok(); });
    //         });
    //     };

    // }]);
    //------------------------------------------------------------------------------------------------------------------------------------------------//
    reembolsoctrl.controller('ModalPrintPendintesCtrl', ['$scope', '$uibModalInstance', 'jsReportSrvc', 'idempresa', function ($scope, $uibModalInstance, jsReportSrvc, idempresa) {
        $scope.params = { fdel: moment().startOf('month').toDate(), fal: moment().endOf('month').toDate(), idempresa: idempresa };

        $scope.ok = function () { $uibModalInstance.close(); };
        $scope.cancel = function () { $uibModalInstance.dismiss('cancel'); };

        var test = false;
        $scope.genReporte = function () {
            $scope.params.fdelstr = moment($scope.params.fdel).isValid() ? moment($scope.params.fdel).format('YYYY-MM-DD') : '';
            $scope.params.falstr = moment($scope.params.fal).isValid() ? moment($scope.params.fal).format('YYYY-MM-DD') : '';
            jsReportSrvc.getPDFReport(test ? 'rkiDet5SW' : 'HyrzNi9rZ', $scope.params).then(function (pdf) { $scope.content = pdf; });
        };

        $scope.genReporte();

    }]);
    //------------------------------------------------------------------------------------------------------------------------------------------------//
    reembolsoctrl.controller('ModalPrintSinLiquidaCtrl', ['$scope', '$uibModalInstance', 'jsReportSrvc', function ($scope, $uibModalInstance, jsReportSrvc) {
        $scope.params = { fdel: moment().startOf('month').toDate(), fal: moment().endOf('month').toDate() };

        $scope.ok = function () { $uibModalInstance.close(); };
        $scope.cancel = function () { $uibModalInstance.dismiss('cancel'); };

        var test = false;
        $scope.genReporte = function () {
            $scope.params.fdelstr = moment($scope.params.fdel).isValid() ? moment($scope.params.fdel).format('YYYY-MM-DD') : '';
            $scope.params.falstr = moment($scope.params.fal).isValid() ? moment($scope.params.fal).format('YYYY-MM-DD') : '';
            jsReportSrvc.getPDFReport(test ? 'SkhrCImOGx' : 'SkhrCImOGx', $scope.params).then(function (pdf) { $scope.content = pdf; });
        };

        $scope.genReporte();

    }]);

    reembolsoctrl.controller('ModalRazonDenegadaCtrl', ['$scope', '$uibModalInstance', 'reembolso', function ($scope, $uibModalInstance, reembolso) {
        console.log(reembolso)
        $scope.razon = reembolso.razon_denegado;

        $scope.cancel = () => {
            $uibModalInstance.dismiss('cancel');
        }
    }]);

}());
