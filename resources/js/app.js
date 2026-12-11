import { mountPlanItemReader } from './plan-item-reader.js';
import { mountPracticeEditor } from './practice-editor.js';
import { mountPracticeFrame } from './practice-frame.js';
import { mountPracticePlayer } from './practice-player.js';
import { mountSkillTagsEditor } from './skill-tags-editor.js';
import { mountSubjectPlanOrder } from './subject-plan-order.js';
import { mountTestBank } from './test-bank.js';
import { mountTestPlayer } from './test-player.js';
import './mathai.js';

const mountedOrderLists = new WeakSet();

const editors = new Map();
const mountedBanks = new WeakSet();
const mountedSkillTags = new WeakSet();
let stopTestPlayer;
let mountedTestPlayer;
let itemReader;
let mountedReader;
let mountedMath;
let mountedPractice;
let mountedStructuredPractice;
let stopPracticePlayer;
let mountedPreview;
let practice;
let stopPreview;
let stopTheoryStepsEditor;
let mountedTheoryStepsEditor;
let stopTheoryFrame;
let mountedTheoryFrame;

async function mountPlanFeatures() {
    for (const list of document.querySelectorAll('[data-plan-order]')) {
        if (!mountedOrderLists.has(list)) {
            mountedOrderLists.add(list);
            mountSubjectPlanOrder(list);
        }
    }

    const player = document.querySelector('[data-practice-player]');
    if (player && player !== mountedPractice) {
        mountedPractice = player;
        practice = mountPracticeFrame(
            player.querySelector('[data-practice-frame]'),
            JSON.parse(player.querySelector('[data-practice-source]').textContent),
            { progressUrl: player.dataset.progressUrl, attempt: player.dataset.practiceAttempt },
        );
    }

    const preview = document.querySelector('[data-practice-editor]');
    if (preview && preview !== mountedPreview) {
        mountedPreview = preview;
        stopPreview = mountPracticeEditor(preview);
    }

    const reader = document.querySelector('[data-theory-reader], [data-practice-reader]');
    if (reader && reader !== mountedReader) {
        mountedReader = reader;
        itemReader = mountPlanItemReader(reader, practice?.flush);
    }

    const structuredPractice = document.querySelector('[data-structured-practice]');
    if (structuredPractice && structuredPractice !== mountedStructuredPractice) {
        mountedStructuredPractice = structuredPractice;
        const source = JSON.parse(structuredPractice.querySelector('[data-practice-source]').textContent);
        stopPracticePlayer = mountPracticePlayer(structuredPractice, source, itemReader);
    }

    const bank = document.querySelector('[data-test-bank]');
    if (bank && !mountedBanks.has(bank)) {
        mountedBanks.add(bank);
        mountTestBank(bank);
    }

    for (const skillTags of document.querySelectorAll('[data-skill-tags]')) {
        if (!mountedSkillTags.has(skillTags)) {
            mountedSkillTags.add(skillTags);
            mountSkillTagsEditor(skillTags);
        }
    }

    const testPlayer = document.querySelector('[data-test-player]');
    if (testPlayer && testPlayer !== mountedTestPlayer) {
        mountedTestPlayer = testPlayer;
        stopTestPlayer = mountTestPlayer(testPlayer);
    }

    if (document.querySelector('[data-theory-editor]')) mountVisibleEditors();

    const theoryStepsEditor = document.querySelector('[data-theory-steps]');
    if (theoryStepsEditor && theoryStepsEditor !== mountedTheoryStepsEditor) {
        mountedTheoryStepsEditor = theoryStepsEditor;
        const { mountTheoryStepsEditor } = await import('./theory-steps-editor.js');
        if (theoryStepsEditor.isConnected) stopTheoryStepsEditor = mountTheoryStepsEditor(theoryStepsEditor);
    }

    const theoryFrame = document.querySelector('[data-theory-frame]');
    if (theoryFrame && theoryFrame !== mountedTheoryFrame) {
        mountedTheoryFrame = theoryFrame;
        const { mountTheoryFrame } = await import('./theory-frame.js');
        if (theoryFrame.isConnected) {
            stopTheoryFrame = mountTheoryFrame(
                theoryFrame.querySelector('[data-theory-code-slot]'),
                JSON.parse(theoryFrame.querySelector('[data-theory-code]').textContent),
            );
        }
    }

    const math = document.querySelector('[data-theory-math]');
    if (math && math !== mountedMath) {
        mountedMath = math;
        const { renderTheoryMath } = await import('./theory-math.js');
        if (math.isConnected) renderTheoryMath(math);
    }
}

async function mountVisibleEditors() {
    const { mountTheoryEditor } = await import('./theory-editor.js');
    for (const [editor, stop] of editors) {
        if (!editor.isConnected) {
            stop();
            editors.delete(editor);
        }
    }
    for (const editor of document.querySelectorAll('[data-theory-editor]')) {
        const section = editor.closest('[data-bank-question], [data-theory-step]');
        if ((!section || section.open) && !editors.has(editor)) editors.set(editor, mountTheoryEditor(editor));
    }
}

document.addEventListener('toggle', (event) => {
    if (event.target.matches?.('[data-bank-question], [data-theory-step]')) mountVisibleEditors();
}, true);

document.addEventListener('DOMContentLoaded', mountPlanFeatures);
document.addEventListener('livewire:navigated', mountPlanFeatures);
document.addEventListener('livewire:navigating', () => {
    for (const stop of editors.values()) stop();
    editors.clear();
    stopTestPlayer?.();
    stopTestPlayer = mountedTestPlayer = undefined;
    itemReader?.destroy();
    stopPracticePlayer?.();
    practice?.destroy();
    stopPreview?.();
    stopTheoryStepsEditor?.();
    stopTheoryFrame?.();
    stopTheoryStepsEditor = mountedTheoryStepsEditor = undefined;
    stopTheoryFrame = mountedTheoryFrame = undefined;
    itemReader = mountedReader = mountedMath = undefined;
    stopPracticePlayer = mountedStructuredPractice = undefined;
    practice = stopPreview = mountedPractice = mountedPreview = undefined;
});
