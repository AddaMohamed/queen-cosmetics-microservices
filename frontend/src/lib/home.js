/** Réglages d'origine de l'accueil (les mêmes que HomeSetting::DEFAULTS) : utilisés si l'API ne répond pas */
export const HOME_DEFAULTS = {
  services_visible: true,
  services: [
    { title: 'Livraison offerte', text: 'Sur chaque commande' },
    { title: 'Paiement à la livraison', text: 'En espèces, à la remise du colis' },
    { title: 'Suivi sur le site', text: 'Depuis votre compte' },
    { title: 'Contact avec le livreur', text: 'Il vous appelle avant de passer' },
  ],
  spotlight_visible: true,
  spotlight_label: 'Le mieux noté',
  spotlight_product_id: null,
  spotlight_color: '#f1f1f3',
  reviews_visible: true,
  reviews_title: 'Ce que nos clients en disent',
  brands_visible: true,
  brands: null,
};
