/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

import { startStimulusApp } from '@symfony/stimulus-bundle';
import AiAssistantController from './js/ai-assistant.js';
import AiRephraseController from './js/ai-rephrase.js';
import BlockController from './js/block.js';
import BlockCollectionController from './js/block-collection.js';
import BlockDuplicateController from './js/block-duplicate.js';
import BlockFocusController from './js/block-focus.js';
import BlockHideController from './js/block-hide.js';
import EaIndexSortController from './js/ea-index-sort.js';
import EmailDataBlockController from './js/email-data-block.js';
import EaSortableController from './js/ea-sortable.js';
import FieldFocusController from './js/field-focus.js';
import FormFieldTemplateController from './js/form-field-template.js';
import FormulaVariablesController from './js/formula-variables.js';
import ImageZoomController from './js/image-zoom.js';
import LegalModelController from './js/legal-model.js';
import TitleConfirmController from './js/title-confirm.js';
import UploadProgressController from './js/upload-progress.js';
import './js/trix-editor.js';
import './js/media-preview.js';
import './js/icon-picker.js';
import './js/block-picker.js';
import './js/mobile-file-accept.js';

// Back-office controllers, used only in EasyAdmin and loaded as their own module tag (see importmap.php), joining the page's one Stimulus application - see controllers.js
globalThis.c975lStimulusApp ??= startStimulusApp();
const app = globalThis.c975lStimulusApp;
app.register('aiAssistant', AiAssistantController);
app.register('aiRephrase', AiRephraseController);
app.register('block', BlockController);
app.register('blockCollection', BlockCollectionController);
app.register('blockDuplicate', BlockDuplicateController);
app.register('blockFocus', BlockFocusController);
app.register('blockHide', BlockHideController);
app.register('eaIndexSort', EaIndexSortController);
app.register('emailDataBlock', EmailDataBlockController);
app.register('eaSortable', EaSortableController);
app.register('fieldFocus', FieldFocusController);
app.register('formFieldTemplate', FormFieldTemplateController);
app.register('formulaVariables', FormulaVariablesController);
// The front's lightbox, opened from a back-office screen too (SocialBundle's calendar panel) - controllers.js, which registers it on the front, is not loaded here
app.register('imageZoom', ImageZoomController);
// Kebab-case on purpose: the identifier is what Stimulus derives data-legal-model-target/-value from, and a camelCase one would look for data-legalModel-* instead
app.register('legal-model', LegalModelController);
// Same kebab-case reasoning, the message being read from data-title-confirm-message-value
app.register('title-confirm', TitleConfirmController);
// Messages read from data-upload-progress-*-message-value, armed per form via UploadProgress::formAttr(), never on <body>
app.register('upload-progress', UploadProgressController);

// Mounts admin controllers on <body>, since EasyAdmin never sets data-controller, else none of these behaviors would connect
document.body.setAttribute(
    'data-controller',
    [document.body.dataset.controller, 'eaIndexSort', 'eaSortable', 'blockCollection', 'blockDuplicate', 'blockFocus', 'blockHide', 'emailDataBlock', 'fieldFocus', 'formFieldTemplate', 'formulaVariables'].filter(Boolean).join(' ')
);
