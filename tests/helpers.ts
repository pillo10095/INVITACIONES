import { Page, Locator, expect } from '@playwright/test';

export class TestHelpers {
  constructor(private page: Page) {}

  async waitForNetworkIdle(timeout = 2000) {
    await this.page.waitForLoadState('networkidle', { timeout });
  }

  async waitForToast(message?: string) {
    const toast = this.page.locator('#toast-container .toast').first();
    await expect(toast).toBeVisible({ timeout: 5000 });
    if (message) {
      await expect(toast).toContainText(message);
    }
    return toast;
  }

  async clickAndWait(selector: string, options?: { waitForNetwork?: boolean }) {
    await this.page.click(selector);
    if (options?.waitForNetwork) {
      await this.waitForNetworkIdle();
    }
  }

  async fillForm(fields: Record<string, string>) {
    for (const [name, value] of Object.entries(fields)) {
      await this.page.fill(`[name="${name}"]`, value);
    }
  }

  async selectOption(selectName: string, value: string) {
    await this.page.selectOption(`[name="${selectName}"]`, value);
  }

  async checkModalOpen(title?: string) {
    const modal = this.page.locator('[role="dialog"][aria-modal="true"]').first();
    await expect(modal).toBeVisible({ timeout: 5000 });
    if (title) {
      await expect(modal).toContainText(title);
    }
    return modal;
  }

  async closeModal() {
    await this.page.keyboard.press('Escape');
    await this.page.waitForTimeout(300);
  }

  async scrollToSection(sectionId: string) {
    await this.page.evaluate((id) => {
      const el = document.getElementById(id);
      if (el) el.scrollIntoView({ behavior: 'smooth' });
    }, sectionId);
    await this.page.waitForTimeout(500);
  }

  async takeScreenshot(name: string) {
    await this.page.screenshot({ path: `tests/screenshots/${name}.png`, fullPage: true });
  }

  async getUrlParams(): Promise<Record<string, string>> {
    return this.page.evaluate(() => {
      const params = new URLSearchParams(window.location.search);
      const result: Record<string, string> = {};
      for (const [key, value] of params) {
        result[key] = value;
      }
      return result;
    });
  }
}

export const BASE_URL = 'http://localhost:8000';

export async function loginAs(page: Page, email: string = 'test@example.com', password: string = 'password123') {
  await page.goto('/');
  await page.click('[data-action="scroll"][data-target="login"]');
  await page.waitForSelector('[role="dialog"][aria-modal="true"]', { timeout: 5000 });
  
  const helpers = new TestHelpers(page);
  await helpers.waitForToast();
  
  // Switch to login tab if needed
  const loginTab = page.locator('[role="tab"]:has-text("Iniciar Sesión")');
  if (await loginTab.isVisible()) {
    await loginTab.click();
  }
  
  await page.fill('#login-email', email);
  await page.fill('#login-password', password);
  await page.click('button:has-text("Iniciar Sesión")');
  await helpers.waitForNetworkIdle(3000);
  await helpers.waitForToast();
}

export async function registerUser(page: Page, userData: {
  nombre: string;
  email: string;
  password: string;
  telefono?: string;
}) {
  await page.goto('/');
  await page.click('[data-action="scroll"][data-target="login"]');
  await page.waitForSelector('[role="dialog"][aria-modal="true"]', { timeout: 5000 });
  
  const helpers = new TestHelpers(page);
  await helpers.waitForToast();
  
  // Switch to register tab
  await page.click('[role="tab"]:has-text("Crear Cuenta")');
  
  await page.fill('#reg-nombre', userData.nombre);
  await page.fill('#reg-email', userData.email);
  if (userData.telefono) {
    await page.fill('#reg-telefono', userData.telefono);
  }
  await page.fill('#reg-password', userData.password);
  await page.fill('#reg-password_confirm', userData.password);
  await page.click('button:has-text("Crear mi cuenta")');
  await helpers.waitForNetworkIdle(3000);
  await helpers.waitForToast();
}

export async function goToCatalogo(page: Page) {
  await page.goto('/');
  await page.waitForLoadState('domcontentloaded');
  await page.click('[data-action="scroll"][data-target="catalogo"]');
  await page.waitForTimeout(500);
  await page.waitForSelector('.plantillas-grid', { timeout: 15000 });
}

export async function filterCategory(page: Page, category: string) {
  await page.click(`[role="tab"]:has-text("${category}")`);
  await page.waitForTimeout(300);
}

export async function openTemplateDemo(page: Page, templateName: string) {
  const card = page.locator('.plantilla-card', { hasText: templateName }).first();
  await card.locator('button:has-text("Ver Demo")').first().click();
  await page.waitForSelector('[role="dialog"][aria-modal="true"]', { timeout: 10000 });
}

export async function startPurchase(page: Page, templateName: string) {
  const card = page.locator('.plantilla-card', { hasText: templateName }).first();
  await card.locator('button:has-text("Seleccionar"), button:has-text("Comprar")').first().click();
  await page.waitForSelector('[role="dialog"][aria-modal="true"]', { timeout: 10000 });
}

export async function waitForCanvasRender(page: Page, selector: string = '[data-illustration]', timeout = 10000) {
  await page.waitForFunction(
    (sel) => {
      const el = document.querySelector(sel);
      if (!el) return false;
      const canvas = el.querySelector('canvas');
      return canvas && canvas.width > 0 && canvas.height > 0;
    },
    selector,
    { timeout }
  );
}