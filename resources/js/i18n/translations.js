import { base } from './sections/base.js';
import { common } from './sections/common.js';
import { publicSection } from './sections/public.js';
import { client } from './sections/client.js';
import { artisan } from './sections/artisan.js';
import { artisanStudio } from './sections/artisanStudio.js';
import { adminOps } from './sections/adminOps.js';
import { adminConfig } from './sections/adminConfig.js';

const buildLocale = (code) => ({
    ...(base[code] || {}),
    ...(common[code] || {}),
    ...(publicSection[code] || {}),
    ...(client[code] || {}),
    ...(artisan[code] || {}),
    ...(artisanStudio[code] || {}),
    ...(adminOps[code] || {}),
    ...(adminConfig[code] || {}),
});

export const translations = {
    en: buildLocale('en'),
    fr: buildLocale('fr'),
    de: buildLocale('de'),
    nl: buildLocale('nl'),
    es: buildLocale('es'),
    pt: buildLocale('pt'),
    it: buildLocale('it'),
};
