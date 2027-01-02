var LOCALE = 'fr\u002DFR';
var BASE_URL = 'https\u003A\u002F\u002Flabelexpress.eu\u002Ffr\u002F';

const calculatorMaterialList = {
  "primary": [
    {
      "name": "Matériaux en papier",
      "list": [
        { "key": "CL_PPKS", "name": "Papier blanc mi-brillant, colle standard" },
        { "key": "CL_PPKM", "name": "Papier blanc mi-brillant, colle forte" },
        { "key": "CL_PPKS24", "name": "Papier blanc mi-brillant, colle standard (24h)" }
      ]
    },
    {
      "name": "Matériaux d'aluminium",
      "list": [
        { "key": "CL_PPBKS", "name": "Film PP blanc, colle standard" },
        { "key": "CL_PPBKM", "name": "Film PP blanc, colle forte" },
        { "key": "CL_PPTKS", "name": "Film PP transparent, colle standard" },
        // TODO Label Express: confirm this material code in WebAPI.
        { "key": "WS_HOLO", "name": "Film holographique, colle standard" },
        { "key": "CL_PPBKS24", "name": "Film PP blanc, colle standard (24h)" }
      ]
    }
  ],
  "advanced": [
    {
      "name": "Matériaux en papier",
      "list": [
        { "key": "CL_PPKS", "name": "Papier blanc mi-brillant, colle standard" },
        { "key": "CL_PPKM", "name": "Papier blanc mi-brillant, colle forte" },
        { "key": "CL_PPKO", "name": "Papier blanc mi-brillant, colle enlevable" },
        { "key": "CL_PPKZ", "name": "Papier doré, colle forte" },
        { "key": "CL_PRKM", "name": "Papier argenté, colle forte" }
      ]
    },
    {
      "name": "Matériaux d'aluminium",
      "list": [
        { "key": "CL_PPBKS", "name": "Film PP blanc, colle standard" },
        { "key": "CL_PPBKM", "name": "Film PP blanc, colle forte" },
        { "key": "CL_PPBKSS", "name": "Film PP blanc, colle standard spéciale" },
        { "key": "CL_PPBKO", "name": "Film PP blanc, colle enlevable" },
        { "key": "CL_PPTKS", "name": "Film PP transparent, colle standard" },
        // TODO Label Express: confirm this material code in WebAPI.
        { "key": "WS_HOLO", "name": "Film holographique, colle standard" },
        { "key": "CL_PPSKM", "name": "Film PP argenté, colle forte" },
        // TODO Label Express: confirm this material code in WebAPI.
        { "key": "WS_HOLO", "name": "Film holographique, colle standard" },
        { "key": "CL_PPBKOP", "name": "Film PP blanc, colle opaque" },
        { "key": "CL_PETBKS", "name": "Film blanc PET, colle standard" }
      ]
    }
  ],
  "special": [
    {
      "name": "Matériaux spéciaux",
      "list": [
        { "key": "WS_PEARLY", "name": "Pearly sun, colle forte" },
        { "key": "WS_MARTELE", "name": "Martelé cream, colle forte" },
        { "key": "WS_IVORY_300", "name": "Ivory 300, colle forte" },
        { "key": "WS_ICY", "name": "Icy white, colle standard" },
        { "key": "WS_IVORY_305", "name": "Ivory 305, colle forte" },
        { "key": "WS_VERGE_CREME", "name": "Verge creme, colle standard" },
        { "key": "WS_VERGE_BLANC", "name": "Verge blanc, colle standard" },
        { "key": "WS_CREAM", "name": "Cream felt, colle forte" },
        { "key": "WS_ECO", "name": "Eco craft, colle forte" }
      ]
    },
    {
      "name": "Matériaux en papier",
      "list": [
        { "key": "CL_PPKZ", "name": "Papier doré, colle forte" },
        { "key": "CL_PRKM", "name": "Papier argenté, colle forte" }
      ]
    },
    {
      "name": "Matériaux d'aluminium",
      "list": [
        { "key": "CL_PPTKS", "name": "Film PP transparent, colle standard" },
        // TODO Label Express: confirm this material code in WebAPI.
        { "key": "WS_HOLO", "name": "Film holographique, colle standard" }
      ]
    }
  ],
  "sheets": [
    {
      "name": "Matériaux en papier",
      "list": [
        { "key": "CL_PPKS", "name": "Papier blanc mi-brillant, colle standard" },
        { "key": "CL_PPKM", "name": "Papier blanc mi-brillant, colle forte" },
        { "key": "CL_PPKO", "name": "Papier blanc mi-brillant, colle enlevable" },
        { "key": "CL_PPKZ", "name": "Papier doré, colle forte" },
        { "key": "CL_PRKM", "name": "Papier argenté, colle forte" }
      ]
    },
    {
      "name": "Matériaux d'aluminium",
      "list": [
        { "key": "CL_PPBKS", "name": "Film PP blanc, colle standard" },
        { "key": "CL_PPBKM", "name": "Film PP blanc, colle forte" },
        { "key": "CL_PPBKSS", "name": "Film PP blanc, colle standard spéciale" },
        { "key": "CL_PPBKO", "name": "Film PP blanc, colle enlevable" },
        { "key": "CL_PPTKS", "name": "Film PP transparent, colle standard" },
        // TODO Label Express: confirm this material code in WebAPI.
        { "key": "WS_HOLO", "name": "Film holographique, colle standard" },
        { "key": "CL_PPSKM", "name": "Film PP argenté, colle forte" },
        // TODO Label Express: confirm this material code in WebAPI.
        { "key": "WS_HOLO", "name": "Film holographique, colle standard" },
        { "key": "CL_PPBKOP", "name": "Film PP blanc, colle opaque" },
        { "key": "CL_PETBKS", "name": "Film blanc PET, colle standard" }
      ]
    }
  ]
};
const allowedMaterialValues = [
  "CL_PPKS",
  "CL_PPKM",
  "CL_PPKO",
  "CL_PPKZ",
  "CL_PRKM",
  "CL_PPBKS",
  "CL_PPBKM",
  "CL_PPBKSS",
  "CL_PPBKO",
  "CL_PPTKS",
  "CL_PPSKM",
  "CL_PPBKOP",
  "CL_PETBKS",
  "WS_PEARLY",
  "WS_MARTELE",
  "WS_IVORY_300",
  "WS_ICY",
  "WS_IVORY_305",
  "WS_VERGE_CREME",
  "WS_VERGE_BLANC",
  "WS_CREAM",
  "WS_ECO",
  "WS_HOLO",
  "CL_PPKS24",
  "CL_PPBKS24"
];
const calculatorMaterialOption = [
  { "key": "CL_PPKS", "o_cw": "0", "o_24h": "0", "o_mq": "1", "mq_value": "1" },
  { "key": "CL_PPKM", "o_cw": "0", "o_24h": "0", "o_mq": "1", "mq_value": "1" },
  { "key": "CL_PPKO", "o_cw": "0", "o_24h": "0", "o_mq": "0", "mq_value": "0" },
  { "key": "CL_PPKZ", "o_cw": "1", "o_24h": "0", "o_mq": "0", "mq_value": "0" },
  { "key": "CL_PRKM", "o_cw": "1", "o_24h": "0", "o_mq": "0", "mq_value": "0" },
  { "key": "CL_PPBKS", "o_cw": "0", "o_24h": "0", "o_mq": "1", "mq_value": "1" },
  { "key": "CL_PPBKM", "o_cw": "0", "o_24h": "0", "o_mq": "1", "mq_value": "1" },
  { "key": "CL_PPBKSS", "o_cw": "0", "o_24h": "0", "o_mq": "0", "mq_value": "0" },
  { "key": "CL_PPBKO", "o_cw": "0", "o_24h": "0", "o_mq": "0", "mq_value": "0" },
  { "key": "CL_PPTKS", "o_cw": "1", "o_24h": "0", "o_mq": "1", "mq_value": "1" },
  { "key": "CL_PPSKM", "o_cw": "1", "o_24h": "0", "o_mq": "0", "mq_value": "0" },
  { "key": "CL_PPBKOP", "o_cw": "0", "o_24h": "0", "o_mq": "0", "mq_value": "0" },
  { "key": "CL_PETBKS", "o_cw": "0", "o_24h": "0", "o_mq": "0", "mq_value": "0" },
  { "key": "WS_PEARLY", "o_cw": "0", "o_24h": "0", "o_mq": "0", "mq_value": "0" },
  { "key": "WS_MARTELE", "o_cw": "0", "o_24h": "0", "o_mq": "0", "mq_value": "0" },
  { "key": "WS_IVORY_300", "o_cw": "0", "o_24h": "0", "o_mq": "0", "mq_value": "0" },
  { "key": "WS_ICY", "o_cw": "0", "o_24h": "0", "o_mq": "0", "mq_value": "0" },
  { "key": "WS_IVORY_305", "o_cw": "0", "o_24h": "0", "o_mq": "0", "mq_value": "0" },
  { "key": "WS_VERGE_CREME", "o_cw": "0", "o_24h": "0", "o_mq": "0", "mq_value": "0" },
  { "key": "WS_VERGE_BLANC", "o_cw": "0", "o_24h": "0", "o_mq": "0", "mq_value": "0" },
  { "key": "WS_CREAM", "o_cw": "0", "o_24h": "0", "o_mq": "0", "mq_value": "0" },
  { "key": "WS_ECO", "o_cw": "0", "o_24h": "0", "o_mq": "0", "mq_value": "0" },
  { "key": "WS_HOLO", "o_cw": "1", "o_24h": "0", "o_mq": "0", "mq_value": "0" },
  { "key": "CL_PPKS24", "o_cw": "0", "o_24h": "1", "o_mq": "0", "mq_value": "0" },
  { "key": "CL_PPBKS24", "o_cw": "0", "o_24h": "1", "o_mq": "0", "mq_value": "0" }
];
const calculatorTypes = { "podstawowy": "type-primary", "zaawansowany": "type-advanced", "specjalny": "type-special", "arkusze": "type-sheets" };
const calculatorErrorTranslations = {
  "min_cost": "Choisissez une quantit\u00e9 sup\u00e9rieur \u00e0 {min_quantity}.",
  "min_width": "Entrez un entier sup\u00e9rieur ou \u00e9gal \u00e0 20.",
  "max_dimension": "La dimension maximale est de 395 mm.",
  "max_side_dimension": "Au moins un des c\u00f4t\u00e9s doit \u00eatre inf\u00e9rieur ou \u00e9gal \u00e0 320 mm.",
  "sheet_size_max_type_3": "La taille de l\u2019\u00e9tiquette est trop grande pour la feuille. Les dimensions maximales sont 272x395mm.",
  "sheet_size_max": "La taille de l\u2019\u00e9tiquette est trop grande pour la feuille.",
  "choose_material": "Choisissez le type de mat\u00e9riau."
};

