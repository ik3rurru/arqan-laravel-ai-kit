import { router } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { afterEach, expect, test, vi } from 'vitest';
import type { Result } from '../types';
import Search from './Search.vue';

const result = (over: Partial<Result> = {}): Result => ({
    id: 1,
    body: 'El gerente está molesto.',
    similarity: null,
    customer: { name: 'Norvela Textil', url: '/customers/1' },
    opportunity: null,
    ...over,
});

const page = (over = {}) =>
    mount(Search, { props: { q: 'cliente', keyword: [], semantic: [], error: null, simulated: false, ...over } });

afterEach(() => vi.restoreAllMocks());

test('searches for the text in the box', async () => {
    const get = vi.spyOn(router, 'get').mockImplementation(() => undefined as never);
    const wrapper = page({ q: '' });

    await wrapper.find('input').setValue('cliente enfadado');
    await wrapper.find('form').trigger('submit');

    expect(get).toHaveBeenCalledWith('/', { q: 'cliente enfadado' }, expect.anything());
});

test('shows both searches side by side, with similarity only in the semantic one', () => {
    const [keyword, semantic] = page({
        keyword: [result({ body: 'literal' })],
        semantic: [result({ body: 'by meaning', similarity: 0.876 })],
    }).findAll('section');

    expect(keyword.text()).toContain('literal');
    expect(keyword.text()).not.toMatch(/\d+ %/);
    expect(semantic.text()).toContain('by meaning');
    expect(semantic.text()).toContain('88 %');
});

test('a similarity of zero is still shown', () => {
    expect(page({ semantic: [result({ similarity: 0 })] }).text()).toContain('0 %');
});

test('links to the customer, and to the opportunity when there is one', () => {
    const links = (over: Partial<Result>) =>
        page({ keyword: [result(over)] }).findAll('li a').map((a) => a.attributes('href'));

    expect(links({})).toEqual(['/customers/1']);
    expect(links({ opportunity: { name: 'Renovación', url: '/opportunities/2' } })).toEqual(['/customers/1', '/opportunities/2']);
});

test('the simulated mode badge appears only in simulated mode', () => {
    expect(page({ simulated: true }).text()).toContain('ARQAN · modo simulado');
    expect(page().text()).not.toContain('modo simulado');
});

test('says so when nothing is found', () => {
    expect(page().text().match(/Sin resultados/g)).toHaveLength(2);
});

test('a provider failure is reported and keyword results stay', () => {
    const wrapper = page({ keyword: [result({ body: 'literal' })], error: 'No disponible' });

    expect(wrapper.find('[role=alert]').text()).toBe('No disponible');
    expect(wrapper.text()).toContain('literal');
});

test('shows no results before the first search', () => {
    expect(page({ q: '' }).findAll('section')).toHaveLength(0);
});
