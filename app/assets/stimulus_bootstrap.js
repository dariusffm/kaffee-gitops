import { startStimulusApp } from '@symfony/stimulus-bundle';

const app = startStimulusApp();
// Die Debug-Ausgabe in der Browser-Konsole bei Bedarf einschalten: app.debug = true;
app.debug = false;
// register any custom, 3rd party controllers here
// app.register('some_controller_name', SomeImportedController);
