/**
 * Pages des cartes surprises (présentation, création). Fichier séparé de
 * celui des invitations de mariage : rien de ce qui est ici ne les touche.
 */
import Alpine from 'alpinejs';
import '../../css/surprise.css';
import builder from './builder';
import countdown from './countdown';
import drawingPad from './drawing-pad';
import myCards from './my-cards';
import photoPicker from './photo-picker';
import voiceRecorder from './voice-recorder';

window.Alpine = Alpine;

Alpine.data('surpriseBuilder', builder);
Alpine.data('countdown', countdown);
Alpine.data('drawingPad', drawingPad);
Alpine.data('myCards', myCards);
Alpine.data('photoPicker', photoPicker);
Alpine.data('voiceRecorder', voiceRecorder);

Alpine.start();
