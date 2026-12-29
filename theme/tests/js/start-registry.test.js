const flushPromises = () => new Promise(process.nextTick);

describe('start-registry.js', () => {
    const setupDom = () => {
        document.body.innerHTML = `
            <form id="restart-registry-form">
                <input id="registry-title" name="title" />
                <select id="event-type" name="event_type">
                    <option value=""></option>
                    <option value="divorce">Divorce</option>
                </select>
                <input id="event-date" name="event_date" />
                <textarea id="registry-story" name="story"></textarea>
                <input type="checkbox" id="is-public" name="is_public" />
                <div id="invitees-group">
                    <input id="invitees" name="invitees" />
                </div>
                <div id="restart-form-error" hidden></div>
                <button type="submit">Create Registry</button>
            </form>
        `;
        window.restartRegistry = {
            lambdaUrl: 'http://localhost:5000',
            username: 'testuser',
            apiKey: 'test-key',
            myAccountUrl: '/my-account/',
            navigate: jest.fn(),
        };
    };

    const loadScript = () => {
        jest.resetModules();
        require('./require-source').requireScript(__dirname, '../../assets/js/start-registry.js');
    };

    beforeEach(() => {
        setupDom();
        global.fetch = jest.fn();
    });

    afterEach(() => {
        jest.restoreAllMocks();
        delete global.fetch;
    });

    test('shows error when title is empty', () => {
        loadScript();

        const form = document.getElementById('restart-registry-form');
        form.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));

        const errorBox = document.getElementById('restart-form-error');
        expect(errorBox.hidden).toBe(false);
        expect(errorBox.textContent).toMatch(/Registry Name is required/);
    });

    const submitAndReadBody = async () => {
        global.fetch.mockResolvedValue({ ok: true, json: async () => ({ data: { url: '/r/' } }) });
        document.getElementById('registry-title').value = 'Fresh start';
        document.getElementById('restart-registry-form')
            .dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));
        await flushPromises();
        return JSON.parse(global.fetch.mock.calls[0][1].body);
    };

    const setPublic = (checked) => {
        const toggle = document.getElementById('is-public');
        toggle.checked = checked;
        toggle.dispatchEvent(new Event('change'));
    };

    test('creates a private registry by default', async () => {
        loadScript();
        document.getElementById('invitees').value = 'sam';

        const body = await submitAndReadBody();

        expect(body.is_private).toBe(true);
        expect(body.meta.invitees).toEqual(['sam']);
    });

    test('creates a public registry only when opted in', async () => {
        loadScript();
        document.getElementById('invitees').value = 'sam';
        setPublic(true);

        const body = await submitAndReadBody();

        expect(body.is_private).toBe(false);
        expect(body.meta.invitees).toEqual([]);
    });

    test('hides and clears invitations when made public, and restores the field', () => {
        loadScript();
        const group = document.getElementById('invitees-group');
        document.getElementById('invitees').value = 'someone';

        setPublic(true);
        expect(group.hidden).toBe(true);
        expect(document.getElementById('invitees').value).toBe('');

        setPublic(false);
        expect(group.hidden).toBe(false);
    });

    test('calls fetch with correct payload on valid submit', async () => {
        global.fetch.mockResolvedValue({ ok: true });
        loadScript();

        document.getElementById('registry-title').value = 'My Registry';

        const form = document.getElementById('restart-registry-form');
        form.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));

        await flushPromises();

        expect(global.fetch).toHaveBeenCalledTimes(1);
        const [url, opts] = global.fetch.mock.calls[0];
        expect(url).toBe(restartRegistry.ajaxUrl + '?action=restart_create_registry');
        expect(opts.method).toBe('POST');
        // expect(opts.headers.Authorization).toMatch(/^Basic /);
    });

    test('redirects to URL returned by server on success', async () => {
        const serverUrl = '/registry/my-registry/';
        global.fetch.mockResolvedValue({
            ok: true,
            status: 201,
            json: async () => ({ data: { url: serverUrl } }),
        });
        loadScript();

        document.getElementById('registry-title').value = 'My Registry';
        const form = document.getElementById('restart-registry-form');
        form.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));

        await flushPromises();

        expect(window.restartRegistry.navigate).toHaveBeenCalledWith(serverUrl);
    });

    test('shows error on non-ok response', async () => {
        global.fetch.mockResolvedValue({
            ok: false,
            status: 500,
            json: async () => ({ detail: 'Server error' }),
        });
        loadScript();

        document.getElementById('registry-title').value = 'My Registry';
        const form = document.getElementById('restart-registry-form');
        form.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));

        await flushPromises();

        const errorBox = document.getElementById('restart-form-error');
        expect(errorBox.hidden).toBe(false);
        expect(errorBox.textContent).toMatch(/Server error/);
    });

    test('shows generic error on fetch failure', async () => {
        global.fetch.mockRejectedValue(new Error('network down'));
        loadScript();

        document.getElementById('registry-title').value = 'My Registry';
        const form = document.getElementById('restart-registry-form');
        form.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));

        await flushPromises();

        const errorBox = document.getElementById('restart-form-error');
        expect(errorBox.hidden).toBe(false);
        expect(errorBox.textContent).toMatch(/Could not reach the server/);
    });
});
