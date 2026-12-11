import { startStimulusApp } from "@symfony/stimulus-bundle";

// Controllers in assets/controllers/ are registered automatically. To add a third-party one:
// const app = startStimulusApp(); app.register('some_controller_name', SomeImportedController);
startStimulusApp();
