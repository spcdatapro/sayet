(function(){

    var onreadfile = angular.module('cpm.onreadfile', []);

    onreadfile.directive('onReadFile', ['$parse', function($parse){
        return {
            restrict: 'A',
            scope: false,
            link: function(scope, element, attrs) {
                var fn = $parse(attrs.onReadFile);

                element.on('change', function(onChangeEvent) {
                    var archivos = Array.prototype.slice.call(
                        (onChangeEvent.srcElement || onChangeEvent.target).files || []
                    );
                    var resultados = [];
                    var pendientes = archivos.length;

                    if (pendientes === 0) {
                        return;
                    }

                    archivos.forEach(function(archivo, index) {
                        var reader = new FileReader();

                        reader.onload = function(onLoadEvent) {
                            resultados[index] = {
                                name: archivo.name,
                                content: onLoadEvent.target.result
                            };
                            pendientes--;

                            if (pendientes === 0) {
                                scope.$apply(function() {
                                    var fileContent = resultados.length === 1
                                        ? resultados[0].content
                                        : resultados;
                                    fn(scope, {$fileContent:fileContent});
                                });
                            }
                        };

                        reader.onerror = function() {
                            resultados[index] = {
                                name: archivo.name,
                                content: ''
                            };
                            pendientes--;

                            if (pendientes === 0) {
                                scope.$apply(function() {
                                    fn(scope, {$fileContent:resultados});
                                });
                            }
                        };

                        reader.readAsText(archivo, /\.xml$/i.test(archivo.name) ? 'UTF-8' : 'windows-1252');
                    });
                });
            }
        };
    }]);

}());
