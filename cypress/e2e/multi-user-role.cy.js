describe('PBI#1 - Manajemen Role & Multi-User (Purchasing & Outlet)', () => {
    const outletAccounts = [
        {
            name: 'Staf Outlet Sekala',
            email: 'outletsekala@takar.test',
            outletName: 'Outlet Sekala',
        },
        {
            name: 'Staf Outlet Atap Langit',
            email: 'outletataplangit@takar.test',
            outletName: 'Outlet Atap Langit',
        },
    ];

    it('Staff Purchasing login, verifikasi akun outlet di seeder, proteksi route Outlet, dan CRUD akun', () => {
        const testEmail = `cypress-outlet-${Date.now()}@takar.test`;

        cy.visit('/login');
        cy.get('input[name="email"]').type('purchasing@takar.test');
        cy.get('input[name="password"]').type('password');
        cy.get('button[type="submit"]').click();

        cy.url().should('include', '/dashboard');
        cy.contains('.nav-link', 'Kelola akun').should('be.visible');

        // Purchasing tidak boleh mengakses halaman khusus Outlet (403)
        cy.request({ url: '/outlet/dashboard', failOnStatusCode: false })
            .its('status')
            .should('eq', 403);

        // Buka halaman Kelola Akun dan pastikan kedua akun Outlet dari seeder terdaftar
        cy.contains('.nav-link', 'Kelola akun').click();
        cy.url().should('include', '/users');
        cy.contains('Staf Outlet Sekala').should('be.visible');
        cy.contains('Outlet Sekala').should('be.visible');
        cy.contains('Staf Outlet Atap Langit').should('be.visible');
        cy.contains('Outlet Atap Langit').should('be.visible');

        // Create akun Outlet sementara
        cy.contains('Tambah akun').click();
        cy.url().should('include', '/users/create');

        cy.get('input[name="name"]').type('Staf Cypress Test');
        cy.get('input[name="email"]').type(testEmail);
        cy.get('select[name="role"]').select('outlet');
        cy.get('input[name="outlet_name"]').should('be.visible').type('Outlet Cypress Test');
        cy.get('input[name="password"]').type('password123');
        cy.get('input[name="password_confirmation"]').type('password123');
        cy.contains('button[type="submit"]', 'Simpan akun').click();

        cy.url().should('include', '/users');
        cy.contains('.alert-success', 'Akun pengguna berhasil ditambahkan.').should('be.visible');

        // Cari akun yang baru dibuat agar tidak tersembunyi paginasi
        cy.get('input[name="search"]').clear().type(testEmail);
        cy.contains('button.search-submit', 'Cari').click();
        cy.contains('Staf Cypress Test').should('be.visible');
        cy.contains('Outlet Cypress Test').should('be.visible');

        // Edit akun tersebut
        cy.contains('tr', testEmail).within(() => {
            cy.contains('a.edit-link', 'Ubah').click();
        });
        cy.url().should('include', '/edit');
        cy.get('input[name="name"]').clear().type('Staf Cypress Edit');
        cy.contains('button[type="submit"]', 'Simpan perubahan').click();

        cy.url().should('include', '/users');
        cy.contains('.alert-success', 'Data akun pengguna berhasil diperbarui.').should('be.visible');

        // Cari lagi lalu hapus akun tersebut agar data tetap bersih
        cy.get('input[name="search"]').clear().type(testEmail);
        cy.contains('button.search-submit', 'Cari').click();
        cy.contains('tr', testEmail).within(() => {
            cy.contains('Staf Cypress Edit').should('be.visible');
            cy.contains('button.delete-link', 'Hapus').click();
        });

        cy.contains('.alert-success', 'Akun pengguna berhasil dihapus.').should('be.visible');
        cy.contains(testEmail).should('not.exist');

        // Logout dari akun Purchasing
        cy.get('button.logout-button').click();
        cy.url().should('include', '/login');
    });

    outletAccounts.forEach(({ name, email, outletName }) => {
        it(`${name} (${email}) login ke Dashboard ${outletName} dan diblokir dari halaman Purchasing`, () => {
            cy.visit('/login');
            cy.get('input[name="email"]').type(email);
            cy.get('input[name="password"]').type('password');
            cy.get('button[type="submit"]').click();

            cy.url().should('include', '/outlet/dashboard');
            cy.contains(outletName).should('be.visible');
            cy.contains(name).should('be.visible');
            cy.contains('Portal Outlet siap digunakan').should('be.visible');
            cy.contains('.nav-link', 'Kelola akun').should('not.exist');

            // Outlet tidak boleh mengakses route khusus Purchasing (403)
            ['/dashboard', '/suppliers', '/users'].forEach((protectedPath) => {
                cy.request({ url: protectedPath, failOnStatusCode: false })
                    .its('status')
                    .should('eq', 403);
            });

            // Logout dari akun Outlet
            cy.get('button.logout-button').click();
            cy.url().should('include', '/login');
        });
    });
});
