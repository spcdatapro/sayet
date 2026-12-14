(function () {

    var compractrl = angular.module('cpm.compractrl', ['cpm.comprasrvc']);

    compractrl.controller('compraCtrl', [
        '$scope', '$filter', 'compraSrvc', 'authSrvc', 'empresaSrvc', 'DTOptionsBuilder', 'proveedorSrvc', 'tipoCompraSrvc', 'toaster', 'cuentacSrvc', 'detContSrvc', '$uibModal', '$confirm', 'monedaSrvc', 'tipoFacturaSrvc',
        'tipoCombustibleSrvc', 'presupuestoSrvc', 'proyectoSrvc', 'jsReportSrvc', '$window', 'periodoContableSrvc', 'tipoCambioSrvc', 'servicioBasicoSrvc', 'localStorageSrvc', 'periodoIvaSrvc',
        ($scope, $filter, compraSrvc, authSrvc, empresaSrvc, DTOptionsBuilder, proveedorSrvc, tipoCompraSrvc, toaster, cuentacSrvc, detContSrvc, $uibModal, $confirm, monedaSrvc, tipoFacturaSrvc,
            tipoCombustibleSrvc, presupuestoSrvc, proyectoSrvc, jsReportSrvc, $window, periodoContableSrvc, tipoCambioSrvc, servicioBasicoSrvc, localStorageSrvc, periodoIvaSrvc
        ) => {

            $scope.lasEmpresas = [];
            $scope.lasCompras = [];
            var hoy = new Date();
            $scope.laCompra = { galones: 0.00, idp: 0.00, ordentrabajo: undefined };
            $scope.editando = false;
            $scope.losProvs = [];
            $scope.losTiposCompra = [];
            $scope.losDetCont = [];
            $scope.elDetCont = { debe: 0.0, haber: 0.0 };
            $scope.lasCtasMov = [];
            $scope.origen = 2;
            $scope.ctasGastoProv = [];
            $scope.yaPagada = false;
            $scope.tranpago = [];
            $scope.monedas = [];
            $scope.dectc = 5;
            $scope.lsttiposfact = [];
            $scope.combustibles = [];
            $scope.facturastr = '';
            $scope.fltrcomp = { fdel: moment().startOf('month').toDate(), fal: moment().endOf('month').toDate(), idot: undefined };
            $scope.proyectos = [];
            $scope.unidades = [];
            $scope.params = { idcompra: 0 };
            $scope.lstproyectoscompra = [];
            $scope.proyectocompra = {};
            $scope.itemsLimit = 10;
            $scope.periodoCerrado = false;
            $scope.presupuesto = {};
            $scope.ot = {};
            $scope.montoMax = 999999999;
            $scope.losCheques = [];
            $scope.tipocambiobgt = {};
            $scope.lasFacturas = [];
            $scope.docsLiquida = [];
            $scope.liquida = false;
            $scope.servicios = [];
            $scope.dtOptions = DTOptionsBuilder.newOptions().withPaginationType('full_numbers').withBootstrap().withOption('responsive', true).withOption('fnRowCallback', rowCallback);
            $scope.usuario = undefined;
            $scope.procesandoCompras = false;
            $scope.creador = undefined;
            $scope.ultimo_usuario = undefined;
            $scope.laCompra.retiva_manual = 0;
            $scope.laCompra.isr_manual = 0;
            var periodoIva = true;

            empresaSrvc.lstEmpresas().then(function (d) { $scope.lasEmpresas = d; });
            tipoCambioSrvc.getLastTC().then(function (d) { $scope.tipocambiogt = +d.lasttc; });

            tipoFacturaSrvc.lstTiposFyN().then(function (d) {
                for (var i = 0; i < d.length; i++) { d[i].id = parseInt(d[i].id); d[i].paracompra = parseInt(d[i].paracompra); }
                $scope.lsttiposfact = d;
            });

            tipoCombustibleSrvc.lstTiposCombustible().then(function (d) {
                for (var i = 0; i < d.length; i++) {
                    d[i].id = parseInt(d[i].id);
                    d[i].impuesto = parseFloat(parseFloat(d[i].impuesto).toFixed(2));
                }
                $scope.combustibles = d;
            });

            authSrvc.getSession().then(function (usrLogged) {
                $scope.usuario = usrLogged;
                if (parseInt(usrLogged.workingon) > 0) {
                    empresaSrvc.getEmpresa(parseInt(usrLogged.workingon)).then(function (d) {
                        $scope.laCompra.objEmpresa = d[0];
                        $scope.dectc = parseInt(d[0].dectc);
                        monedaSrvc.lstMonedas().then(function (l) {
                            $scope.monedas = l;
                            proyectoSrvc.lstProyectosPorEmpresa(+$scope.laCompra.objEmpresa.id).then(function (d) {
                                $scope.proyectos = d;
                                $scope.resetCompra();
                            });
                            $scope.loadServicios(+$scope.laCompra.objEmpresa.id);
                        });
                    });
                }
            });

            function getCompraInicial() {
                let idcompra = localStorageSrvc.get('idfactura');
                if (idcompra != null && idcompra != undefined) {
                    localStorageSrvc.clear('idfactura');
                    $scope.getCompra(+idcompra);
                }
            };


            proveedorSrvc.lstProveedores().then(function (d) { $scope.losProvs = d; });

            tipoCompraSrvc.lstTiposCompra().then(function (d) {
                for (var i = 0; i < d.length; i++) { d[i].id = parseInt(d[i].id); }
                $scope.losTiposCompra = d;
            });

            $scope.loadPresupuestosProveedor = (idproveedor) => compraSrvc.getOtsProveedor(idproveedor, (!!$scope.laCompra.objEmpresa ? $scope.laCompra.objEmpresa.id : $scope.laCompra.idempresa)).then((d) => $scope.ots = d);

            $scope.loadFacturas = (idproveedor) => compraSrvc.getFacturas(idproveedor, (!!$scope.laCompra.objEmpresa ? $scope.laCompra.objEmpresa.id : $scope.laCompra.idempresa)).then((d) => $scope.lasFacturas = d);

            $scope.loadDataProvs = () => $scope.itemsLimit = $scope.itemsLimit + 10;

            $scope.fetch = function ($select) { };

            $scope.loadUnidadesProyecto = (idproyecto) => proyectoSrvc.lstUnidadesProyecto(+idproyecto).then((d) => $scope.unidades = d);

            $scope.loadServicios = (idempresa) => servicioBasicoSrvc.getContadores(+idempresa).then((d) => $scope.servicios = d);

            $scope.proyectoSelected = (item) => $scope.loadUnidadesProyecto(item.id);

            $scope.fillDataCompraOt = (idot) => {
                const idx = $scope.ots.findIndex(i => +i.id === +idot);
                if (idx > -1) {
                    const otSelected = $scope.ots[idx];
                    $scope.laCompra.objMoneda = $scope.monedas.find(m => +m.id === +otSelected.idmoneda);
                    $scope.laCompra.idproyecto = otSelected.idproyecto;
                    $scope.laCompra.conceptomayor = otSelected.notas;
                    compraSrvc.getMontoOt(idot).then(d => {
                        $scope.montoMax = d.monto;
                    });
                    // compraSrvc.getCheques(idot).then(d => { $scope.losCheques = d; });
                } else {
                    $scope.montoMax = 999999999;
                }
            }

            $scope.resetCompra = function () {
                $scope.laCompra = {
                    fechaingreso: new Date(), fechafactura: new Date(), creditofiscal: 0, extraordinario: 0, noafecto: 0.0,
                    objEmpresa: $scope.laCompra.objEmpresa, objMoneda: {}, tipocambio: 1, isr: 0.00, galones: 0.00, idp: 0.00, objTipoCombustible: {},
                    totfact: 0.00, subtotal: 0.00, iva: 0.00, ordentrabajo: undefined, idproyecto: undefined, idunidad: undefined, nombrerecibo: undefined,
                    idcheque: undefined, alcontado: 0, iddocliquida: undefined, idservicio: undefined, lecturaini: undefined,
                    lecturafin: undefined, preciouni: undefined, ffin: new Date(), fini: moment().startOf('month').toDate(), retiva: '0.00', fven: new Date()
                };
                $scope.laCompra.mesiva = $scope.laCompra.fechaingreso.getMonth() + 1;
                $scope.search = "";
                $scope.facturastr = '';
                $scope.losDetCont = [];
                $scope.tranpago = [];
                $scope.docsLiquida = [];
                $scope.yaPagada = false;
                $scope.editando = false;
                $scope.liquida = false;
                monedaSrvc.getMoneda(parseInt($scope.laCompra.objEmpresa.idmoneda)).then(function (m) {
                    $scope.laCompra.objMoneda = m[0];
                    $scope.laCompra.tipocambio = parseFloat(m[0].tipocambio).toFixed(5);
                });
                $scope.periodoCerrado = false;
                $scope.unidades = [];
                $scope.ots = [];
                goTop();
            };

            $scope.chkFecha = function (qFecha, cual) {
                if (qFecha != null && qFecha != undefined) {
                    switch (cual) {
                        case 1:
                            if ($scope.laCompra.objProveedor != null && $scope.laCompra.objProveedor != undefined) {
                                $scope.laCompra.fechapago = moment(qFecha).add(parseInt($scope.laCompra.objProveedor.diascred), 'days').toDate();
                            }
                            break;
                    }
                }
            };

            $scope.setMesIva = function (fing) {
                if (fing != null && fing != undefined) {
                    $scope.laCompra.mesiva = (moment(fing).month() + 1);
                } else {
                    $scope.laCompra.mesiva = undefined;
                }
            };

            $scope.$watch('laCompra.fechaingreso', function (newValue, oldValue) {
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
                            $scope.periodoCerrado = +periodoIva === 0 && $scope.laCompra.totfact > 0 && !$scope.laCompra.id ? $scope.calcular() : false;
                        });
                    } else {
                        $scope.periodoCerrado = true;
                    }
                }
            });

            $scope.$watch('laCompra.fechafactura', function (newValue, oldValue) {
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
                            $scope.periodoCerrado = +periodoIva === 0 && $scope.laCompra.totfact > 0 && !$scope.laCompra.id ? $scope.calcular() : false;
                        });
                    }
                    $scope.periodoCerrado = true;
                }
            });

            $scope.chkExisteCompra = function () {
                //console.log($scope.laCompra); return;
                var params = { idproveedor: 0, nit: '', serie: '', documento: 0, ordentrabajo: 0 };
                if ($scope.laCompra.objProveedor != null && $scope.laCompra.objProveedor != undefined) {
                    params.idproveedor = +$scope.laCompra.objProveedor.id;
                    params.nit = $scope.laCompra.objProveedor.nit != null && $scope.laCompra.objProveedor.nit != undefined ? $scope.laCompra.objProveedor.nit.trim() : '';
                }

                if ($scope.laCompra.serie != null && $scope.laCompra.serie != undefined) { params.serie = $scope.laCompra.serie.trim(); }

                if ($scope.laCompra.documento != null && $scope.laCompra.documento != undefined) { params.documento = +$scope.laCompra.documento; }

                if (params.documento > 0) {
                    compraSrvc.existeCompra(params).then(function (d) {
                        if (+d.existe == 1) {
                            var mensaje = 'La factura ' + d.serie + '-' + d.documento + ' del proveedor ' + d.proveedor + ' (' + d.nit + ') ';
                            mensaje += 'ya existe en la empresa ' + d.empresa + ' (' + d.abreviaempresa + '). Favor revisar.';
                            toaster.pop({
                                type: 'error', title: 'Esta factura ya existe',
                                body: mensaje, timeout: 9000
                            });
                        }
                    });
                }
            };

            function esCombustible() {
                if ($scope.laCompra.objTipoCompra != null && $scope.laCompra.objTipoCompra != undefined) {
                    if ($scope.laCompra.objTipoCompra.id != null && $scope.laCompra.objTipoCompra.id != undefined) {
                        if (parseInt($scope.laCompra.objTipoCompra.id) == 3) {
                            return true;
                        }
                    }

                }
                return false;
            }


            calcIDP = (genidp) => {
                //if (genidp && $scope.laCompra.objTipoCombustible != null && $scope.laCompra.objTipoCombustible != undefined) {
                if (genidp && !!$scope.laCompra.objTipoCombustible) {
                    //const galones = $scope.laCompra.galones != null && $scope.laCompra.galones != undefined ? parseFloat($scope.laCompra.galones) : 0.00;
                    const galones = !!$scope.laCompra.galones ? parseFloat($scope.laCompra.galones) : 0.00;
                    //const impuesto = $scope.laCompra.objTipoCombustible.impuesto != null && $scope.laCompra.objTipoCombustible.impuesto != undefined ? parseFloat($scope.laCompra.objTipoCombustible.impuesto) : 0.00;
                    const impuesto = !!$scope.laCompra.objTipoCombustible.impuesto ? parseFloat($scope.laCompra.objTipoCombustible.impuesto) : 0.00;
                    let monto = 0.00;
                    monto = $scope.laCompra.objTipoCombustible.id == 2 ? (galones * 0.9) * impuesto : galones * impuesto;
                    return monto.toFixed(2);
                }
                return 0.00;
            }

            $scope.calcular = function () {
                // console.log($scope.laCompra.objTipoFactura);
                let geniva = true;
                const genidp = esCombustible();
                //var totFact = $scope.laCompra.totfact != null && $scope.laCompra.totfact != undefined ? parseFloat($scope.laCompra.totfact) : 0;
                const totFact = !!$scope.laCompra.totfact ? parseFloat($scope.laCompra.totfact) : 0;
                //var noAfecto = $scope.laCompra.noafecto != null && $scope.laCompra.noafecto != undefined ? parseFloat($scope.laCompra.noafecto) : 0;
                const noAfecto = !!$scope.laCompra.noafecto ? parseFloat($scope.laCompra.noafecto) : 0;
                let exento = 0.00, subtotal = 0.00;

                //if ($scope.laCompra.objTipoFactura != null && $scope.laCompra.objTipoFactura != undefined) { geniva = parseInt($scope.laCompra.objTipoFactura.generaiva) === 1; }
                if (!!$scope.laCompra.objTipoFactura) { geniva = parseInt($scope.laCompra.objTipoFactura.generaiva) === 1; }
                geniva = $scope.laCompra.objTipoCompra.id == 5 ? false : geniva; 

                $scope.laCompra.idp = calcIDP(genidp);

                exento = parseFloat($scope.laCompra.idp) + noAfecto;
                subtotal = totFact - exento;

                if ($scope.laCompra.objProveedor.pequeniocont == 1) {
                    $scope.laCompra.subtotal = totFact;
                    $scope.laCompra.iva = 0.00;
                } else {
                    if (periodoIva) {
                        if (noAfecto <= totFact) {
                            $scope.laCompra.subtotal = geniva ? parseFloat(subtotal / 1.12).toFixed(2) : subtotal;
                            $scope.laCompra.iva = geniva ? parseFloat($scope.laCompra.subtotal * 0.12).toFixed(2) : 0.00;
                        } else {
                            $scope.laCompra.noafecto = 0;
                            toaster.pop({
                                type: 'error', title: 'Error en el monto de No afecto.',
                                body: 'El monto de No afecto no puede ser mayor al total de la factura.', timeout: 7000
                            });
                        }
                    } else {
                        $scope.periodoCerrado = true;
                        toaster.pop({ type: 'warning', title: 'Periodo de IVA', body: 'Periodo de IVA cerrado, no se puede modificar ni calcular el IVA', timeout: 7000 });
                    }
                }
            };

            $scope.esDePresupuesto = async () => {
                if (+$scope.idot > 0 && !$scope.ot.id) {
                    // console.log('ID OT DESDE COMPRA = ', +$scope.idot);
                    $scope.fltrcomp.idot = +$scope.idot;
                    await presupuestoSrvc.getOt($scope.idot).then(d => {
                        $scope.ot = d[0];
                        $scope.getCompra(0, $scope.fltrcomp.idot);
                    });
                    await presupuestoSrvc.getPresupuesto($scope.ot.idpresupuesto).then(d => { $scope.presupuesto = d[0]; });
                }
            };

            $scope.$watch('laCompra.objEmpresa', function (newValue, oldValue) {
                if (newValue != null && newValue != undefined) {
                    $scope.esDePresupuesto();
                    $scope.getLstCompras();
                }
            });

            $scope.getConcepto = (qProv) => {
                $scope.chkExisteCompra();
                $scope.loadPresupuestosProveedor(qProv.id);
                compraSrvc.getCheques(qProv.id).then(d => { $scope.losCheques = d; });
                $scope.loadFacturas(qProv.id);
                if (!$scope.laCompra.id > 0) {
                    if (!!qProv) {
                        $scope.laCompra.conceptomayor = qProv.concepto;
                        $scope.laCompra.fechapago = moment($scope.laCompra.fechaingreso).add(parseInt(qProv.diascred), 'days').toDate();
                        $scope.laCompra.objMoneda = $filter('getById')($scope.monedas, parseInt(qProv.idmoneda));
                        $scope.laCompra.tipocambio = parseFloat(qProv.tipocambioprov).toFixed($scope.dectc);
                    }
                }

                $scope.laCompra.objTipoFactura = qProv.pequeniocont == 1 ? {
                    "id": 3, "desctipofact": "ElectrónicaPequeño contribuyente",
                    "generaiva": "0", "paracompra": 1, "paraventa": "0", "notas": "0", "siglas": "FPC", "grupo": "Facturas"
                } :
                    {
                        "id": 1, "desctipofact": "Electrónica", "generaiva": "1", "paracompra": 1, "paraventa": "1", "notas": "0",
                        "siglas": "FCE", "grupo": "Facturas"
                    }

            };

            $scope.setTipoCambio = function (qmoneda) {
                if ($scope.laCompra.id > 0 || ($scope.laCompra.objProveedor != null && $scope.laCompra.objProveedor != undefined)) {
                    if (parseInt(qmoneda.id) === parseInt($scope.laCompra.objProveedor.idmoneda)) {
                        $scope.laCompra.tipocambio = parseFloat($scope.laCompra.objProveedor.tipocambioprov);
                    } else {
                        $scope.laCompra.tipocambio = parseFloat(qmoneda.tipocambio).toFixed(5);
                    }
                } else { $scope.laCompra.tipocambio = parseFloat(qmoneda.tipocambio).toFixed(5); }
            };

            dateToStr = (fecha) => !!fecha ? (fecha.getFullYear() + '-' + (fecha.getMonth() + 1) + '-' + fecha.getDate()) : '';

            function procDataCompras(data) {
                for (var i = 0; i < data.length; i++) {
                    data[i].documento = parseInt(data[i].documento);
                    data[i].mesiva = parseInt(data[i].mesiva);
                    data[i].totfact = parseFloat(parseFloat(data[i].totfact).toFixed(2));
                    data[i].noafecto = parseFloat(parseFloat(data[i].noafecto).toFixed(2));
                    data[i].subtotal = parseFloat(parseFloat(data[i].subtotal).toFixed(2));
                    data[i].iva = parseFloat(parseFloat(data[i].iva).toFixed(2));
                    data[i].isr = parseFloat(parseFloat(data[i].isr).toFixed(2));
                    data[i].fechaingreso = moment(data[i].fechaingreso).toDate();
                    data[i].fechafactura = moment(data[i].fechafactura).toDate();
                    data[i].fechapago = moment(data[i].fechapago).toDate();
                    data[i].creditofiscal = parseInt(data[i].creditofiscal);
                    data[i].extraordinario = parseInt(data[i].extraordinario);
                    data[i].idproveedor = parseInt(data[i].idproveedor);
                    data[i].idtipocompra = parseInt(data[i].idtipocompra);
                    data[i].cantpagos = parseInt(data[i].cantpagos);
                    data[i].idmoneda = parseInt(data[i].idmoneda);
                    data[i].tipocambio = parseFloat(parseFloat(data[i].tipocambio).toFixed(5));
                    data[i].idtipofactura = parseInt(data[i].idtipofactura);
                    data[i].idtipocombustible = parseInt(data[i].idtipocombustible);
                    data[i].galones = parseFloat(parseFloat(data[i].galones).toFixed(2));
                    data[i].galones = parseFloat(parseFloat(data[i].galones).toFixed(2));
                    data[i].idp = parseFloat(parseFloat(data[i].idp).toFixed(2));
                    data[i].alcontado = +data[i].alcontado;
                    data[i].fecpagoformisr = moment(data[i].fecpagoformisr).isValid() ? moment(data[i].fecpagoformisr).toDate() : null;
                    data[i].lecturaini = +data[i].lecturaini;
                    data[i].lecturafin = +data[i].lecturafin;
                    data[i].fini = moment(data[i].fechaini).toDate();
                    data[i].ffin = moment(data[i].fechafin).toDate();
                    data[i].fven = moment(data[i].fechaven).toDate();
                    data[i].retiva = +data[i].retiva;
                }
                return data;
            }

            function procDataDet(data) {
                for (var i = 0; i < data.length; i++) {
                    data[i].debe = parseFloat(data[i].debe);
                    data[i].haber = parseFloat(data[i].haber);
                }
                return data;
            }

            $scope.getLstCompras = function () {
                $scope.fltrcomp.fdelstr = moment($scope.fltrcomp.fdel).format('YYYY-MM-DD');
                $scope.fltrcomp.falstr = moment($scope.fltrcomp.fal).format('YYYY-MM-DD');
                $scope.fltrcomp.idempresa = +$scope.laCompra.objEmpresa.id;
                compraSrvc.lstComprasFltr($scope.fltrcomp).then(function (d) {
                    $scope.lasCompras = procDataCompras(d);
                    getCompraInicial();
                });
            };

            $scope.getDetCont = (idcomp) => detContSrvc.lstDetalleCont($scope.origen, parseInt(idcomp)).then(function (detc) { $scope.losDetCont = procDataDet(detc); });

            $scope.modalISR = function () {
                var modalInstance = $uibModal.open({
                    animation: true,
                    templateUrl: 'modalISR.html',
                    controller: 'ModalISR',
                    resolve: {
                        compra: function () {
                            return $scope.laCompra;
                        }
                    }
                });

                modalInstance.result.then(function (idcompra) {
                    $scope.getCompra(parseInt(idcompra));
                }, function () { return 0; });
            };

            $scope.modalIVA = function () {
                var modalInstance = $uibModal.open({
                    animation: true,
                    templateUrl: 'modalIVA.html',
                    controller: 'ModalIVA',
                    resolve: {
                        compra: function () {
                            return $scope.laCompra;
                        }
                    }
                });

                modalInstance.result.then(function (idcompra) {
                    $scope.getCompra(parseInt(idcompra));
                });
            };

            formatoNumero = (numero, decimales) => $filter('number')(numero, decimales);

            $scope.getCompra = function (idcomp, idot) {
                $scope.creador = undefined;
                $scope.ultimo_usuario = undefined;
                $scope.losDetCont = [];
                $scope.ots = [];
                $scope.elDetCont = { debe: 0.0, haber: 0.0, objCuenta: undefined, idcuenta: undefined };

                compraSrvc.getCompra(idcomp, idot).then((d) => {
                    if (d.length > 0) {
                        $scope.laCompra = procDataCompras(d)[0];
                        authSrvc.getPerfil($scope.laCompra.idusuario).then((usr) => { $scope.creador = usr[0].iniciales });
                        if ($scope.laCompra.ultusuario > 0) {
                            authSrvc.getPerfil($scope.laCompra.ultusuario).then((usr) => { $scope.ultimo_usuario = usr[0].iniciales });
                        }
                        $scope.laCompra.objProveedor = $filter('getById')($scope.losProvs, $scope.laCompra.idproveedor);
                        $scope.loadFacturas($scope.laCompra.idproveedor);
                        $scope.laCompra.objMoneda = $filter('getById')($scope.monedas, $scope.laCompra.idmoneda);
                        $scope.laCompra.objTipoFactura = $filter('getById')($scope.lsttiposfact, $scope.laCompra.idtipofactura);
                        $scope.laCompra.objTipoCombustible = $filter('getById')($scope.combustibles, $scope.laCompra.idtipocombustible);
                        if ($scope.laCompra.idtipocompra > 0) {
                            tipoCompraSrvc.getTipoCompra($scope.laCompra.idtipocompra).then(function (tc) { $scope.laCompra.objTipoCompra = tc[0]; });
                        }
                        $scope.editando = true;
                        cuentacSrvc.getByTipo($scope.laCompra.idempresa, 0).then(function (d) { $scope.lasCtasMov = d; });
                        $scope.loadUnidadesProyecto($scope.laCompra.idproyecto);
                        $scope.loadServicios(+$scope.laCompra.idempresa);
                        $scope.getDetCont($scope.laCompra.id);
                        $scope.loadProyectosCompra($scope.laCompra.id);
                        $scope.resetProyectoCompra();
                        $scope.loadPresupuestosProveedor($scope.laCompra.idproveedor);
                        empresaSrvc.getEmpresa(parseInt($scope.laCompra.idempresa)).then(function (d) { $scope.laCompra.objEmpresa = d[0]; });
                        compraSrvc.getTransPago($scope.laCompra.id).then(function (d) {
                            for (var i = 0; i < d.length; i++) {
                                d[i].idtranban = parseInt(d[i].idtranban);
                                d[i].numero = parseInt(d[i].numero);
                                d[i].monto = parseFloat(d[i].monto);
                            }
                            $scope.tranpago = d;
                            $scope.yaPagada = $scope.tranpago.length > 0;
                        });

                        compraSrvc.getDocLiquida($scope.laCompra.id).then(function (d) {
                            for (var i = 0; i < d.length; i++) {
                                d[i].factura = d[i].factura;
                                d[i].monto = parseFloat(d[i].monto);
                                d[i].moneda = d[i].moneda;
                            }
                            $scope.docsLiquida = d;
                            $scope.liquida = $scope.docsLiquida.length > 0;
                        });

                        if ($scope.laCompra.isr > 0) {
                            if ($scope.laCompra.noformisr == '' || $scope.laCompra.noformisr == undefined || $scope.laCompra.noformisr == null) {
                                $scope.modalISR();
                            }
                        }
                        var tmp = $scope.laCompra, coma = ', ';

                        $scope.facturastr = tmp.nomproveedor + coma + tmp.siglas + '-' + tmp.serie + '-' + tmp.documento + coma + moment(tmp.fechafactura).format('DD/MM/YYYY') + coma + tmp.desctipocompra + coma + 'Total: ' + tmp.moneda + ' ';
                        $scope.facturastr += formatoNumero(tmp.totfact, 2) + coma + 'No afecto: ' + tmp.moneda + ' ' + formatoNumero(tmp.noafecto, 2) + coma + ' Subtotal: ' + tmp.moneda + ' ' + formatoNumero(tmp.subtotal, 2) + coma;
                        $scope.facturastr += 'I.V.A.: ' + tmp.moneda + ' ' + formatoNumero(tmp.iva, 2) + coma + 'I.S.R.: ' + tmp.moneda + ' ' + formatoNumero(tmp.isr, 2) + coma + 'I.D.P.: ' + tmp.moneda + ' ' + formatoNumero(tmp.idp, 2);
                    } else {
                        //console.log('PROVEEDORES = ', $scope.losProvs);
                        $scope.laCompra.objProveedor = $filter('getById')($scope.losProvs, $scope.ot.idproveedor);
                        $scope.laCompra.idproyecto = $scope.presupuesto.idproyecto;
                        $scope.getConcepto($scope.laCompra.objProveedor);
                        $scope.laCompra.totfact = $scope.ot.monto;
                        $scope.calcular();
                    }
                    goTop();
                });

            };

            function execCreate(obj) {
                console.log(obj);
                compraSrvc.editRow(obj, 'c').then(function (d) {
                    if (+d.lastid > 0) {
                        $scope.getLstCompras();
                        $scope.getCompra(parseInt(d.lastid));
                    } else {
                        toaster.pop({
                            type: 'error', title: 'Error en la creación de la factura.',
                            body: 'La factura de este proveedor no pudo ser creada. Favor verifique que los datos estén bien ingresados y que la factura de este proveedor no exista.', timeout: 9000
                        });
                    }
                });
            }

            $scope.revisar = function (obj) {
                if (obj.idservicio > 0) {
                    servicioBasicoSrvc.getNombreServ(obj.idservicio).then(function (d) {
                        const resp = d[0];
                        obj.servicio = resp.nombre;
                    });

                    var modal = $uibModal.open({
                        animation: true,
                        templateUrl: 'modalConfirm.html',
                        controller: 'modalConfirmCtrl',
                        windowClass: 'app-modal-window',
                        resolve: {
                            factura: obj
                        }
                    });

                    modal.result.then(function () {
                        addCompra(obj);
                    });
                } else {
                    addCompra(obj);
                }
            }

            function execUpdate(obj) {
                //console.log(obj);
                compraSrvc.editRow(obj, 'u').then(function (d) {
                    $scope.getLstCompras();
                    $scope.getCompra(parseInt(d.lastid));
                });
            }

            $scope.openSelectCtaGastoProv = function (obj, op) {
                var modalInstance = $uibModal.open({
                    animation: true,
                    templateUrl: 'modalSelectCtaGastoProv.html',
                    controller: 'ModalCtasGastoProvCtrl',
                    resolve: {
                        lstctasgasto: function () {
                            return $scope.ctasGastoProv;
                        }
                    }
                });

                modalInstance.result.then(function (selectedItem) {
                    obj.ctagastoprov = selectedItem.idcuentac;
                    switch (op) {
                        case 'c': execCreate(obj); break;
                        case 'u': execUpdate(obj); break;
                    }
                }, function () { return 0; });
            };

            setObjCompra = (obj) => {
                obj.idempresa = parseInt(obj.objEmpresa.id);
                obj.idproveedor = parseInt(obj.objProveedor.id);
                obj.conceptoprov = obj.objProveedor.concepto;
                obj.idtipocompra = parseInt(obj.objTipoCompra.id);
                obj.creditofiscal = obj.creditofiscal != null && obj.creditofiscal != undefined ? obj.creditofiscal : 0;
                obj.extraordinario = obj.extraordinario != null && obj.extraordinario != undefined ? obj.extraordinario : 0;
                obj.ordentrabajo = +$scope.idpresupuesto > 0 ? +$scope.idpresupuesto : (!!obj.ordentrabajo ? obj.ordentrabajo : 0);
                obj.fechaingresostr = dateToStr(obj.fechaingreso);
                obj.fechafacturastr = dateToStr(obj.fechafactura);
                obj.fechapagostr = dateToStr(obj.fechapago);
                obj.idmoneda = parseInt(obj.objMoneda.id);
                obj.idtipofactura = parseInt(obj.objTipoFactura.id);
                obj.idtipocombustible = obj.objTipoCombustible != null && obj.objTipoCombustible != undefined ? (obj.objTipoCombustible.id != null && obj.objTipoCombustible.id != undefined ? obj.objTipoCombustible.id : 0) : 0;
                obj.idunidad = obj.idunidad != null && obj.idunidad !== undefined ? +obj.idunidad : 0;
                // obj.ordencompra = obj.ordencompra !== null && obj.ordencompra !== undefined ? obj.ordencompra : 0;
                if (obj.nombrerecibo == null || obj.nombrerecibo == undefined) {
                    delete obj.nombrerecibo;
                }
                obj.alcontado = obj.alcontado != null && obj.alcontado !== undefined ? +obj.alcontado : 0;
                obj.iddocliquida = obj.iddocliquida != null && obj.iddocliquida !== undefined ? obj.iddocliquida : null;
                //obj.idtipocombustible = 0;
                //obj.idproyecto = 0;
                obj.idservicio = obj.idservicio !== null && obj.idservicio !== undefined ? +obj.idservicio : null;
                obj.lecturaini = obj.lecturaini !== null && obj.lecturaini !== undefined ? +obj.lecturaini : null;
                obj.lecturafin = obj.lecturafin !== null && obj.lecturafin !== undefined ? +obj.lecturafin : null;
                obj.preciouni = obj.preciouni !== null && obj.preciouni !== undefined ? obj.preciouni : null;
                obj.ffin = obj.ffin !== null && obj.ffin !== undefined ? dateToStr(obj.ffin) : null;
                obj.fini = obj.fini !== null && obj.fini !== undefined ? dateToStr(obj.fini) : null;
                obj.fven = obj.fven !== null && obj.fven !== undefined ? dateToStr(obj.fven) : null;
                obj.idusuario = $scope.usuario.uid;
                return obj;
            }

            function addCompra(obj) {
                // console.log(obj);
                obj = setObjCompra(obj);
                proveedorSrvc.getLstCuentasCont(obj.idproveedor, obj.idempresa).then((lstCtas) => {
                    $scope.ctasGastoProv = lstCtas;
                    switch (true) {
                        case $scope.ctasGastoProv.length == 0:
                            proveedorSrvc.lstCuentacProv(obj.idproveedor, obj.idempresa).then((lstCtas) => {
                                $scope.ctasGastoProv = lstCtas;
                                if ($scope.ctasGastoProv.length == 1) {
                                    obj.ctagastoprov = parseInt($scope.ctasGastoProv[0].idcuentac);
                                    execCreate(obj);
                                }
                                else {
                                    toaster.pop({
                                        type: 'error', title: 'Error en la creación de la factura.',
                                        body: 'La factura de este proveedor no pudo ser creada. Favor verifique que el proveedor tenga una cuenta contable.', timeout: 9000
                                    });
                                };
                            });
                            break;
                        case $scope.ctasGastoProv.length == 1:
                            obj.ctagastoprov = parseInt($scope.ctasGastoProv[0].idcuentac);
                            execCreate(obj);
                            break;
                        case $scope.ctasGastoProv.length > 1:
                            $scope.openSelectCtaGastoProv(obj, 'c');
                            break;
                    }
                });
            };

            $scope.updCompra = (obj) => {
                $confirm({
                    text: 'Este proceso eliminará el detalle contable que ya se haya ingresado y se creará uno nuevo. ¿Seguro(a) de continuar?',
                    title: 'Actualización de factura de compra', ok: 'Sí', cancel: 'No'
                }).then(() => {
                    obj = setObjCompra(obj);
                    proveedorSrvc.getLstCuentasCont(obj.idproveedor, obj.idempresa).then((lstCtas) => {
                        $scope.ctasGastoProv = lstCtas;
                        switch (true) {
                            case $scope.ctasGastoProv.length == 0:
                                obj.ctagastoprov = 0;
                                //console.log(obj);
                                execUpdate(obj);
                                break;
                            case $scope.ctasGastoProv.length == 1:
                                obj.ctagastoprov = parseInt($scope.ctasGastoProv[0].idcuentac);
                                //console.log(obj);
                                execUpdate(obj);
                                break;
                            case $scope.ctasGastoProv.length > 1:
                                $scope.openSelectCtaGastoProv(obj, 'u');
                                break;
                        }
                    });
                });
            };

            $scope.delCompra = (obj) => {
                $confirm({
                    text: '¿Seguro(a) de eliminar esta factura de compra? (También se eliminará su detalle contable)',
                    title: 'Eliminar factura de compra', ok: 'Sí', cancel: 'No'
                }).then(() => {
                    compraSrvc.editRow({ id: obj.id, idusuario: $scope.usuario.uid }, 'd').then(() => {
                        $scope.getLstCompras();
                        $scope.resetCompra();
                    });
                });
            };

            $scope.loadProyectosCompra = function (idcompra) {
                compraSrvc.lstProyectosCompra(+idcompra).then(function (d) {
                    $scope.lstproyectoscompra = d;
                });
            };

            $scope.resetProyectoCompra = function () {
                $scope.proyectocompra = {
                    id: 0, idcompra: $scope.laCompra.id, idproyecto: undefined, idcuentac: undefined, monto: null
                }
                $scope.periodoCerrado = false;
            };

            $scope.getProyectoCompra = function (idproycompra) {
                compraSrvc.getProyectoCompra(+idproycompra).then(function (d) {
                    $scope.proyectocompra = d[0];
                });
            };

            $scope.addProyectoCompra = function (obj) {
                compraSrvc.editRow(obj, 'cd').then(function (d) {
                    $scope.loadProyectosCompra(obj.idcompra);
                    $scope.getProyectoCompra(d.lastid);
                });
            };

            $scope.updProyectoCompra = function (obj) {
                compraSrvc.editRow(obj, 'ud').then(function () {
                    $scope.loadProyectosCompra(obj.idcompra);
                    $scope.getProyectoCompra(obj.id);
                });
            };

            $scope.delProyectoCompra = function (obj) {
                compraSrvc.editRow({ id: obj.id }, 'dd').then(function () {
                    $scope.loadProyectosCompra(obj.idcompra);
                    $scope.resetProyectoCompra();
                });
            };

            $scope.bindCheque = () => {
                const modalInstance = $uibModal.open({
                    animation: true,
                    templateUrl: 'modalBindChq.html',
                    controller: 'ModalBindChq',
                    resolve: {
                        compra: () => $scope.laCompra
                    }
                });

                modalInstance.result.then(() => $scope.getCompra($scope.laCompra.id), () => { });
            };

            $scope.printChequesSinFact = () => {
                var modalInstance = $uibModal.open({
                    animation: true,
                    templateUrl: 'modalChequeSinFact.html',
                    controller: 'ModalListChequeSinFactCtrl',
                    windowClass: 'app-modal-window',
                    resolve: {
                        cheques: () => $scope.losCheques
                    }
                });

                modalInstance.result.then(function (obj) {
                    $scope.laCompra.idcheque = obj.id;
                    $scope.laCompra.totfact = obj.monto.toString().replace(',', '');
                    $scope.laCompra.objMoneda = $scope.monedas.find(m => +m.id === +obj.idmoneda);
                    $scope.laCompra.conceptomayor = obj.concepto;
                    $scope.laCompra.tipocambio = obj.tipocambio;
                    $scope.calcular();
                }, function () { return 0; });
            };

            $scope.printFacturas = () => {
                var modalInstance = $uibModal.open({
                    animation: true,
                    templateUrl: 'modalNotasCredito.html',
                    controller: 'ModalListFacturasCtrl',
                    windowClass: 'app-modal-window',
                    resolve: {
                        facturas: () => $scope.lasFacturas
                    }
                });

                modalInstance.result.then(function (obj) {
                    $scope.laCompra.iddocliquida = obj.id;
                    $scope.laCompra.totfact = obj.saldo.toString().replace(',', '');
                    $scope.laCompra.objMoneda = $scope.monedas.find(m => +m.id === +obj.idmoneda);
                    $scope.laCompra.idproyecto = obj.idproyecto;
                    $scope.laCompra.tipocambio = obj.tipocambio;
                    $scope.laCompra.ordentrabajo = obj.ordentrabajo;
                });
            };

            $scope.setInfoContador = () => {
                var modalInstance = $uibModal.open({
                    animation: true,
                    templateUrl: 'modalContadores.html',
                    controller: 'ModalContadoresCtrl',
                    windowClass: 'app-modal-window',
                    resolve: {
                        servicios: () => $scope.servicios,
                        laCompra: () => $scope.laCompra
                    }
                });

                modalInstance.result.then(function (obj) {
                    console.log(obj);
                    $scope.laCompra.idservicio = obj.idservicio > 0 ? obj.idservicio : $scope.laCompra.idservicio;
                    $scope.laCompra.lecturaini = obj.lecturaini > 0 ? obj.lecturaini : $scope.laCompra.lecturaini;
                    $scope.laCompra.lecturafin = obj.lecturafin > 0 ? obj.lecturafin : $scope.laCompra.lecturafin;
                    $scope.laCompra.fini = obj.fini > 0 ? obj.fini : $scope.laCompra.fini;
                    $scope.laCompra.ffin = obj.ffin > 0 ? obj.ffin : $scope.laCompra.ffin;
                    $scope.laCompra.fven = obj.fven > 0 ? obj.fven : $scope.laCompra.fven;
                    $scope.laCompra.idproyecto = obj.idproyecto > 0 ? obj.idproyecto : $scope.laCompra.idproyecto;
                    $scope.loadUnidadesProyecto($scope.laCompra.idproyecto);
                    $scope.laCompra.idunidad = obj.idunidad > 0 ? obj.idunidad : $scope.laCompra.idunidad;
                });
            };

            $scope.zeroDebe = function (valor) { $scope.elDetCont.debe = parseFloat(valor) > 0 ? 0.0 : $scope.elDetCont.debe; };
            $scope.zeroHaber = function (valor) { $scope.elDetCont.haber = parseFloat(valor) > 0 ? 0.0 : $scope.elDetCont.haber; };

            $scope.loadDetaCont = function () {
                $scope.losDetCont = [];
                detContSrvc.lstDetalleCont($scope.origen, +$scope.laCompra.id).then(function (detc) {
                    $scope.losDetCont = procDataDet(detc);
                    $scope.elDetCont = { debe: 0.0, haber: 0.0, objCuenta: undefined, idcuenta: undefined };
                });
            };

            $scope.addDetCont = function (obj) {
                obj.origen = $scope.origen;
                obj.idorigen = parseInt($scope.laCompra.id);
                obj.debe = parseFloat(obj.debe);
                obj.haber = parseFloat(obj.haber);
                obj.idcuenta = parseInt(obj.objCuenta.id);
                obj.idusuario = $scope.usuario.uid;
                detContSrvc.editRow(obj, 'c').then(function () {
                    detContSrvc.lstDetalleCont($scope.origen, parseInt($scope.laCompra.id)).then(function (detc) {
                        $scope.losDetCont = procDataDet(detc);
                        $scope.elDetCont = { debe: 0.0, haber: 0.0, objCuenta: undefined, idcuenta: undefined };
                        $scope.searchcta = "";
                    });
                });
            };

            $scope.updDetCont = function (obj) {
                var modalInstance = $uibModal.open({
                    animation: true,
                    templateUrl: 'modalUpdDetCont.html',
                    // controlador en ventactrl (esto pasa debido a que tienen el mismo nombre)
                    controller: 'ModalUpdDetContCtrl',
                    resolve: {
                        detalle: function () { return obj; },
                        idempresa: function () { return +$scope.laCompra.idempresa; },
                        idusuario: function () { return $scope.usuario.uid; }
                    }
                });

                modalInstance.result.then(function (respuesta) {
                    $scope.loadDetaCont();
                    if (respuesta) {
                        toaster.pop({ type: 'error', title: 'Detalle de gasto por proyecto', body: respuesta, timeout: 10000 });
                    }
                })
            }

            $scope.delDetCont = function (obj) {
                $confirm({ text: '¿Seguro(a) de eliminar esta cuenta?', title: 'Eliminar cuenta contable', ok: 'Sí', cancel: 'No' }).then(function () {
                    detContSrvc.editRow({ id: obj.id, idcompra: $scope.laCompra.id, idusuario: $scope.usuario.uid }, 'd').then(function () { $scope.getDetCont(obj.idorigen); });
                });
            };

            //$scope.printVersion = function(){ PrintElem('#toPrint', 'Factura de compra'); };
            $scope.printVersion = function (obj) {

                var test = false;

                jsReportSrvc.getPDFReport(test ? '' : 'Hyh6Ta31z', { idcompra: obj.id }).then(function (pdf) { $window.open(pdf); });


            };

            $scope.modISR = function (agregar) {
                if (agregar) {
                    $scope.laCompra.isr = (+$scope.laCompra.isr + 0.01).toFixed(2);
                } else {
                    $scope.laCompra.isr = (+$scope.laCompra.isr - 0.01).toFixed(2);
                }

                var suma = agregar ? 0 : 1;

                compraSrvc.modificarISR($scope.laCompra.id, $scope.laCompra.isr, $scope.laCompra.idempresa, suma, $scope.laCompra.tipocambio).then(function (d) {
                    $scope.getCompra($scope.laCompra.id);
                    toaster.pop({
                        type: d.tipo, title: 'Modificación de ISR.',
                        body: d.mensaje, timeout: 9000
                    });
                });
            }

            $scope.modRIVA = function (agregar) {
                if (agregar) {
                    $scope.laCompra.retiva = (+$scope.laCompra.retiva + 0.01).toFixed(2);
                } else {
                    $scope.laCompra.retiva = (+$scope.laCompra.retiva - 0.01).toFixed(2);
                }

                var suma = agregar ? 0 : 1;

                compraSrvc.modificarRIVA($scope.laCompra.id, $scope.laCompra.retiva, $scope.laCompra.idempresa, suma, $scope.laCompra.tipocambio).then(function (d) {
                    $scope.getCompra($scope.laCompra.id);
                    toaster.pop({
                        type: d.tipo, title: 'Modificación de retención de IVA.',
                        body: d.mensaje, timeout: 9000
                    });
                });
            }

            $scope.tercerDecimal = function (tipo) {
                let titulo = tipo === 1 ? 'Retencion de ISR' : 'Retencion de IVA';
                $confirm({ text: '¿Desea agregar un tercer decimal al ' + titulo + '?', title: 'Tercer decimal', ok: 'Sí', cancel: 'No' })
                    .then(() => {
                        if (tipo === 1) {
                            $scope.laCompra.decimal_isr = 3;
                        } else {
                            $scope.laCompra.decimal_iva = 3;
                        }
                        $scope.updCompra($scope.laCompra);
                    })
            }

            $scope.calcularRetIVA = function () {
                if ($scope.laCompra.retiva_manual == 1) return;
            };
            $scope.abrirRetIVAQ = function () {
                $scope.retivaQtemp = parseFloat($scope.laCompra.retiva) || 0;
                $('#modalRetIVAQ').modal('show');
            };
            $scope.$watch('laCompra.objMoneda', function (nueva, vieja) {
                if (!nueva || !vieja) return;

                // Recalcular solo si no son manuales
                if ($scope.laCompra.retiva_manual != 1 && nueva.id !== vieja.id) {
                    $scope.calcularRetIVA();
                }

                if ($scope.laCompra.isr_manual != 1 && nueva.id !== vieja.id) {
                    $scope.calcularISR();
                }
            });
            $scope.guardarRetIVAQ = function () {
                if (!$scope.laCompra.id || $scope.laCompra.id == 0) {

                    if ($scope.retivaQtemp == 0) {
                        // 0 significa NO manual
                        $scope.laCompra.retiva_manual = 0;
                        $scope.calcularRetIVA();   // hace la automática
                    } else {
                        // cualquier número > 0 = manual
                        $scope.laCompra.retiva_manual = 1;
                        $scope.laCompra.retiva = $scope.retivaQtemp;
                    }


                    $('#modalRetIVAQ').modal('hide');
                    return;
                }


                let datos = angular.copy($scope.laCompra);
                datos.iddocliquida = datos.iddocliquida || null;
                datos.ctagastoprov = datos.ctagastoprov || null;
                datos.fechaingresostr = datos.fechaingresostr || datos.fechaingreso;
                datos.fechafacturastr = datos.fechafacturastr || datos.fechafactura;
                datos.fechapagostr = datos.fechapagostr || datos.fechapago;
                datos.conceptoprov = datos.conceptoprov || null;

                if ($scope.retivaQtemp == 0) {
                    datos.retiva_manual = 0;
                    datos.retiva = 0;
                } else {
                    datos.retiva_manual = 1;
                    datos.retiva = $scope.retivaQtemp;
                }

                compraSrvc.editRow(datos, 'u').then(function () {
                    if ($scope.retivaQtemp == 0) {
                        // dejarla automática visualmente
                        $scope.laCompra.retiva_manual = 0;
                        $scope.calcularRetIVA();
                    } else {
                        // manual visualmente
                        $scope.laCompra.retiva_manual = 1;
                        $scope.laCompra.retiva = $scope.retivaQtemp;
                    }
                });

                $('#modalRetIVAQ').modal('hide');
            };

            $scope.calcularISR = function () {
                if ($scope.laCompra.isr_manual == 1) return;
            };
            $scope.abrirISR = function () {
                $scope.isrQtemp = parseFloat($scope.laCompra.isr) || 0;
                $('#modalISR').modal('show');
            };
            $scope.guardarISR = function () {
                if (!$scope.laCompra.id || $scope.laCompra.id == 0) {
                    if ($scope.isrQtemp == 0) {
                        $scope.laCompra.isr_manual = 0;
                        $scope.calcularISR();
                    } else {
                        $scope.laCompra.isr_manual = 1;
                        $scope.laCompra.isr = $scope.isrQtemp;
                    }
                    $('#modalISR').modal('hide');
                    return;
                }

                let datos = angular.copy($scope.laCompra);
                datos.iddocliquida = datos.iddocliquida || null;
                datos.ctagastoprov = datos.ctagastoprov || null;
                datos.fechaingresostr = datos.fechaingresostr || datos.fechaingreso;
                datos.fechafacturastr = datos.fechafacturastr || datos.fechafactura;
                datos.fechapagostr = datos.fechapagostr || datos.fechapago;
                datos.conceptoprov = datos.conceptoprov || null;

                if ($scope.isrQtemp == 0) {
                    datos.isr_manual = 0;
                    datos.isr = 0;
                } else {
                    datos.isr_manual = 1;
                    datos.isr = $scope.isrQtemp;
                }

                compraSrvc.editRow(datos, 'u').then(function () {
                    if ($scope.isrQtemp == 0) {
                        $scope.laCompra.isr_manual = 0;
                        $scope.calcularISR();
                    } else {
                        $scope.laCompra.isr_manual = 1;
                        $scope.laCompra.isr = $scope.isrQtemp;
                    }
                });

                $('#modalISR').modal('hide');
            };

            // carga masiva de compras desde archivos XML
            $scope.showContent = $fileContent => {
                $scope.archivos = Array.isArray($fileContent)
                    ? $fileContent
                    : [{name: 'archivo seleccionado', content: $fileContent || ''}];
            };

            $scope.procesarCompras = () => {
                if ($scope.procesandoCompras) return;

                const archivos = $scope.archivos || [];

                if (archivos.length === 0) {
                    toaster.pop({
                        type: 'error', title: 'Error en el archivo',
                        body: 'Seleccione una carpeta antes de procesar los archivos.', timeout: 9000
                    });
                    return;
                }

                $scope.procesandoCompras = true;
                $scope.progresoCompras = {
                    procesados: 0,
                    total: archivos.length,
                    archivo: ''
                };
                const resultado = {
                    insertadas: [],
                    ya_existen: [],
                    con_problemas: []
                };

                const procesarArchivo = indice => {
                    if (indice >= archivos.length) return;

                    const archivo = archivos[indice];
                    $scope.progresoCompras.archivo = archivo.name || `Archivo ${indice + 1}`;

                    return compraSrvc.comprasMasivas({
                        archivos: [archivo],
                        idempresa: $scope.usuario.workingon,
                        usuario: $scope.usuario.uid
                    }).then(d => {
                        if (!d || !Array.isArray(d.insertadas) ||
                            !Array.isArray(d.ya_existen) || !Array.isArray(d.con_problemas)) {
                            resultado.con_problemas.push({
                                archivo: $scope.progresoCompras.archivo,
                                problema: 'El servidor devolvió un resultado inválido al procesar este archivo.'
                            });
                            return;
                        }

                        resultado.insertadas.push(...d.insertadas);
                        resultado.ya_existen.push(...d.ya_existen);
                        resultado.con_problemas.push(...d.con_problemas);
                    }, () => {
                        resultado.con_problemas.push({
                            archivo: $scope.progresoCompras.archivo,
                            problema: 'No fue posible procesar este archivo por un error de comunicación con el servidor.'
                        });
                    }).then(() => {
                        $scope.progresoCompras.procesados = indice + 1;
                        return procesarArchivo(indice + 1);
                    });
                };

                procesarArchivo(0).then(() => {
                    $uibModal.open({
                        animation: true,
                        templateUrl: 'modalResultadoComprasMasivas.html',
                        controller: 'ModalResultadoComprasMasivasCtrl',
                        size: 'lg',
                        resolve: {
                            resultado: () => resultado
                        }
                    });
                }).finally(() => {
                    $scope.procesandoCompras = false;
                    $scope.progresoCompras = null;
                });
            }

            $scope.printFactura = compra => {
                if (compra.url && compra.url.trim() !== '') {
                    const url = compra.url.trim() + compra.firmaelectronica.trim();
                    $window.open(url, '_blank');
                } else {
                    jsReportSrvc.getPDFReport('ByH91yTeXg', { idcompra: compra.id }).then(pdf => $window.open(pdf));
                }
            }
        }]);
    //------------------------------------------------------------------------------------------------------------------------------------------------//
    compractrl.controller('ModalCtasGastoProvCtrl', ['$scope', '$uibModalInstance', 'lstctasgasto', function ($scope, $uibModalInstance, lstctasgasto) {
        $scope.lasCtasGasto = lstctasgasto;
        $scope.selectedCta = [];

        $scope.ok = function () {
            $uibModalInstance.close($scope.selectedCta[0]);
        };

        $scope.cancel = function () {
            $uibModalInstance.dismiss('cancel');
        };
    }]);
    //------------------------------------------------------------------------------------------------------------------------------------------------//
    compractrl.controller('ModalISR', ['$scope', '$uibModalInstance', 'compra', 'compraSrvc', function ($scope, $uibModalInstance, compra, compraSrvc) {
        $scope.compra = compra;
        $scope.compra.isrlocal = parseFloat(($scope.compra.isr * $scope.compra.tipocambio).toFixed(5));
        //console.log($scope.compra);

        $scope.setMesAnio = function () {
            if (moment($scope.compra.fecpagoformisr).isValid()) {
                $scope.compra.mesisr = moment($scope.compra.fecpagoformisr).month() + 1;
                $scope.compra.anioisr = moment($scope.compra.fecpagoformisr).year();
            }
        };

        $scope.ok = function () {
            $scope.compra.noformisr = $scope.compra.noformisr != null && $scope.compra.noformisr != undefined ? $scope.compra.noformisr : '';
            $scope.compra.noaccisr = $scope.compra.noaccisr != null && $scope.compra.noaccisr != undefined ? $scope.compra.noaccisr : '';
            $scope.compra.fecpagoformisrstr = moment($scope.compra.fecpagoformisr).isValid() ? moment($scope.compra.fecpagoformisr).format('YYYY-MM-DD') : '';
            $scope.compra.mesisr = $scope.compra.mesisr != null && $scope.compra.mesisr != undefined ? $scope.compra.mesisr : 0;
            $scope.compra.anioisr = $scope.compra.anioisr != null && $scope.compra.anioisr != undefined ? $scope.compra.anioisr : 0;
            compraSrvc.editRow($scope.compra, 'uisr').then(function () { $uibModalInstance.close($scope.compra.id); });
        };

        $scope.cancel = function () {
            $uibModalInstance.dismiss('cancel');
        };

    }]);
    //------------------------------------------------------------------------------------------------------------------------------------------------//
    compractrl.controller('ModalTercerDecimal', ['$scope', '$uibModalInstance', 'compra', 'tipo', function ($scope, $uibModalInstance, compra, tipo) {

        $scope.compra = compra;
        $scope.tipo = tipo === 1 ? 'ISR' : 'IVA';
        $scope.tercerDecimal = 0.001;


        $scope.ok = function (numero) {
            $uibModalInstance.close(numero);
        };

        $scope.cancel = function () {
            $uibModalInstance.dismiss('cancel');
        };

    }]);
    //------------------------------------------------------------------------------------------------------------------------------------------------//
    // compractrl.controller('ModalUpdDetContCompraCtrl', ['$scope', '$uibModalInstance', 'detalle', 'cuentacSrvc', 'idempresa', 'detContSrvc', '$confirm', 'toaster', function ($scope, $uibModalInstance, detalle, cuentacSrvc, idempresa, detContSrvc, $confirm, toaster) {
    //     $scope.detcont = detalle;
    //     $scope.cuentas = [];

    //     cuentacSrvc.getByTipo(idempresa, 0).then(function (d) { $scope.cuentas = d; });

    //     $scope.ok = function (respuesta) { console.log('hola 1'); $uibModalInstance.close(respuesta); };
    //     $scope.cancel = function () { $uibModalInstance.dismiss('cancel'); };

    //     $scope.zeroDebe = function (valor) { $scope.detcont.debe = parseFloat(valor) > 0 ? 0.0 : $scope.detcont.debe; };
    //     $scope.zeroHaber = function (valor) { $scope.detcont.haber = parseFloat(valor) > 0 ? 0.0 : $scope.detcont.haber; };

    //     $scope.actualizar = function (obj) {
    //         $confirm({ text: '¿Seguro(a) de guardar los cambios?', title: 'Modificar detalle contable', ok: 'Sí', cancel: 'No' })
    //             .then(() => {
    //                 detContSrvc.editRow(obj, 'u')
    //             })
    //             .then((respuesta) => { 
    //                 console.log(respuesta); 
    //                 $scope.ok(respuesta); 
    //             })
    //     }

    // }]);
    //------------------------------------------------------------------------------------------------------------------------------------------------//
    compractrl.controller('ModalBindChq', ['$scope', '$uibModalInstance', 'compra', 'compraSrvc', function ($scope, $uibModalInstance, compra, compraSrvc) {
        $scope.compra = compra;
        $scope.lstCheques = [];
        $scope.chqbind = {
            idtranban: undefined,
            idtipodoc: 1,
            documento: $scope.compra.documento,
            fechadoc: moment($scope.compra.fechafactura).format('YYYY-MM-DD'),
            monto: $scope.compra.totfact - $scope.compra.isr,
            serie: $scope.compra.serie,
            iddocto: +$scope.compra.id,
            fechaliquidastr: moment().format('YYYY-MM-DD')
        };

        $scope.loadCheques = () => compraSrvc.getChequesProveedor({
            idproveedor: $scope.compra.idproveedor, idempresa: $scope.compra.idempresa, idmoneda: $scope.compra.idmoneda, idcompra: $scope.compra.id
        }).then((data) => $scope.lstCheques = data);

        $scope.ok = function () {
            // console.log('TRANBAN:', $scope.chqbind);
            compraSrvc.editRow($scope.chqbind, 'addtotranban').then(() => $uibModalInstance.close($scope.compra.id));
        };

        $scope.cancel = function () {
            $uibModalInstance.dismiss('cancel');
        };

        $scope.loadCheques();

    }]);

    //---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------//
    compractrl.controller('ModalListChequeSinFactCtrl', ['$scope', '$uibModalInstance', 'cheques', function ($scope, $uibModalInstance, cheques) {
        $scope.cheques = cheques;


        $scope.cancel = () => $uibModalInstance.dismiss('cancel');

        $scope.ok = (chq) => $uibModalInstance.close(chq);


    }]);

    //---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------//
    compractrl.controller('ModalListFacturasCtrl', ['$scope', '$uibModalInstance', 'facturas', function ($scope, $uibModalInstance, facturas) {
        $scope.facturas = facturas;


        $scope.cancel = () => $uibModalInstance.dismiss('cancel');

        $scope.ok = (fact) => $uibModalInstance.close(fact);


    }]);

    //---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------//
    compractrl.controller('ModalContadoresCtrl', ['$scope', '$uibModalInstance', 'servicios', 'laCompra', 'servicioBasicoSrvc',
        function ($scope, $uibModalInstance, servicios, laCompra, servicioBasicoSrvc) {
            $scope.servicios = servicios;
            $scope.compra = laCompra;
            $scope.obj = { idservicio: undefined, lecturaini: undefined, lecturafin: undefined, precio: undefined };

            $scope.obj.idservicio = $scope.compra.idservicio !== null && $scope.compra.idservicio !== undefined ? $scope.compra.idservicio : undefined;
            $scope.obj.lecturaini = $scope.compra.lecturaini !== null && $scope.compra.lecturaini !== undefined ? $scope.compra.lecturaini : undefined;
            $scope.obj.lecturafin = $scope.compra.lecturafin !== null && $scope.compra.lecturafin !== undefined ? $scope.compra.lecturafin : undefined;
            $scope.obj.precio = $scope.compra.preciouni !== null && $scope.compra.preciouni !== undefined ? $scope.compra.preciouni : undefined;
            $scope.obj.ffin = $scope.compra.ffin !== null && $scope.compra.ffin !== undefined ? $scope.compra.ffin : undefined;
            $scope.obj.fini = $scope.compra.fini !== null && $scope.compra.fini !== undefined ? $scope.compra.fini : undefined;
            $scope.obj.fven = $scope.compra.fven !== null && $scope.compra.fven !== undefined ? $scope.compra.fven : undefined;

            $scope.setProy = function (idproyecto, idunidad, idservicio) {
                $scope.obj.idproyecto = idproyecto;
                $scope.obj.idunidad = idunidad;

                servicioBasicoSrvc.getLecturaCompra(idservicio).then(function (d) {
                    var respuesta = d[0];
                    $scope.obj.lecturaini = +respuesta.lectura;
                    $scope.obj.fini = moment(respuesta.fechaini).toDate();
                    $scope.obj.ffin = moment(respuesta.fechafin).toDate();
                });

            }

            $scope.cancel = () => $uibModalInstance.dismiss('cancel');

            $scope.ok = (obj) => $uibModalInstance.close(obj);


        }]);

    //------------------------------------------------------------------------------------------------------------------------------------------------//
    compractrl.controller('ModalIVA', ['$scope', '$uibModalInstance', 'compra', 'compraSrvc', function (
        $scope, $uibModalInstance, compra, compraSrvc) {

        // procesar datos
        compra.fechaiva = moment(compra.fechaiva).isValid ? moment(compra.fechaiva).toDate() : undefined;
        compra.formmesiva = compra.formmesiva > 0 ? +compra.formmesiva : undefined;
        compra.anioiva = compra.anioiva > 0 ? +compra.anioiva : undefined;

        // asignar compra global igual a copmra
        $scope.compra = compra;

        // cuando se modifique la fecha modifiacar anio y mes
        $scope.setMesAnio = function () {
            if (moment($scope.compra.fechaiva).isValid()) {
                $scope.compra.formmesiva = moment($scope.compra.fechaiva).month() + 1;
                $scope.compra.anioiva = moment($scope.compra.fechaiva).year();
                $scope.compra.fechastriva = moment($scope.compra.fechaiva).format('YYYY-MM-DD');
            };
        }

        // asiganar id de compra
        $scope.compra.idcompraiva = compra.id;

        $scope.ok = function () {
            // generar formulario de iva y cerrar
            compraSrvc.editRow($scope.compra, 'civa').then(function () { $uibModalInstance.close(compra.id); });
        };

        $scope.cancel = function () {
            $uibModalInstance.dismiss('cancel');
        };

    }]);

    // -------------------------------------------- confirmacion -----------------------------------------------------------------
    compractrl.controller('modalConfirmCtrl', ['$scope', '$uibModalInstance', 'factura', function ($scope, $uibModalInstance, factura) {
        factura.lecturasrv = parseInt(factura.lecturafin);
        factura.inicial = parseInt(factura.lecturaini);
        factura.fechasrv = moment(factura.ffin).toDate();
        factura.fechasrv = moment(factura.fechasrv).format('DD/MM/YYYY');
        factura.fechainicial = moment(factura.fini).toDate();
        factura.fechainicial = moment(factura.fechainicial).format('DD/MM/YYYY');
        $scope.factura = factura;

        $scope.ok = function () {
            $uibModalInstance.close(true);
        };

        $scope.cancel = function () {
            $uibModalInstance.dismiss('cancel');
        };

    }]);

    compractrl.controller('ModalResultadoComprasMasivasCtrl', [
        '$scope', '$uibModalInstance', 'resultado',
        function ($scope, $uibModalInstance, resultado) {
            $scope.resultado = resultado;
            $scope.errorSeleccionado = null;

            $scope.mostrarError = error => {
                $scope.errorSeleccionado = $scope.errorSeleccionado === error ? null : error;
            };

            $scope.cerrar = () => $uibModalInstance.close();
        }
    ]);
}());
