import './styles/app.scss';
import { Application } from '@hotwired/stimulus';
import Typewriter from './controllers/typewriter_controller.js';
import Reveal from './controllers/reveal_controller.js';
import ProjectFilter from './controllers/project_filter_controller.js';
import Navbar from './controllers/navbar_controller.js';
import CursorGlow from './controllers/cursor_glow_controller.js';
import Feedback from './controllers/feedback_controller.js';
import Editor from './controllers/editor_controller.js';
const app = Application.start();
for (const [name, controller] of Object.entries({
    typewriter: Typewriter,
    reveal: Reveal,
    'project-filter': ProjectFilter,
    navbar: Navbar,
    'cursor-glow': CursorGlow,
    feedback: Feedback,
    editor: Editor,
})) {
    app.register(name, controller);
}
