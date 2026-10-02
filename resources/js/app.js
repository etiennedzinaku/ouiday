import Alpine from 'alpinejs';
import whatsapp from './whatsapp';

window.Alpine = Alpine;

// Envoi des invitations sur WhatsApp (choix de l'application, suivi des envois).
Alpine.store('wa', whatsapp);

Alpine.start();
