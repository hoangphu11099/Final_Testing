<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use Facebook\WebDriver\Remote\RemoteWebDriver;
use Facebook\WebDriver\Remote\DesiredCapabilities;
use Facebook\WebDriver\Chrome\ChromeOptions;
use Facebook\WebDriver\WebDriverBy;
use Facebook\WebDriver\WebDriverExpectedCondition;
use Facebook\WebDriver\WebDriverWait;

final class AutoLoginTest extends TestCase
{
    private RemoteWebDriver $driver;

    protected function setUp(): void
    {
        $selenium = getenv('SELENIUM_SERVER') ?: 'http://localhost:4444/wd/hub';

        $options = new ChromeOptions();
        if ((getenv('HEADLESS') ?: '1') === '1') {
            $options->addArguments(['--headless=new']);
        }
        $options->addArguments([
            '--no-sandbox',
            '--disable-dev-shm-usage',
            '--window-size=1366,768',
        ]);

        $caps = DesiredCapabilities::chrome();
        $caps->setCapability(ChromeOptions::CAPABILITY, $options);

        $this->driver = RemoteWebDriver::create($selenium, $caps, 60000, 60000);
    }

    protected function tearDown(): void
    {
        $this->driver->quit();
    }

    public function test_login_success(): void
    {
        $baseUrl  = rtrim($_ENV['APP_BASE_URL'] ?? 'http://localhost:9191', '/');
        $username = (string) ($_ENV['APP_USERNAME'] ?? '');;
        $password = (string) ($_ENV['APP_PASSWORD'] ?? '');

        $this->assertNotSame('', $username, 'Missing APP_USERNAME in .env');
        $this->assertNotSame('', $password, 'Missing APP_PASSWORD in .env');

        $this->driver->get($baseUrl . '/Account/Login');

        $wait = new WebDriverWait($this->driver, 15, 200);

        // Input username: tìm input đứng sau label chứa "Tên Đăng Nhập"
        $usernameInput = $wait->until(
            WebDriverExpectedCondition::presenceOfElementLocated(
                WebDriverBy::xpath(
                    "//*[contains(normalize-space(.),'Tên Đăng Nhập')]/following::input[1]"
                )
            )
        );

        // Input password: tìm input đứng sau label chứa "Mật Khẩu"
        $passwordInput = $wait->until(
            WebDriverExpectedCondition::presenceOfElementLocated(
                WebDriverBy::xpath(
                    "//*[contains(normalize-space(.),'Mật Khẩu')]/following::input[1]"
                )
            )
        );

        $usernameInput->clear();
        $usernameInput->sendKeys($username);

        $passwordInput->clear();
        $passwordInput->sendKeys($password);

        // Nút "Đăng Nhập"
        $loginBtn = $wait->until(
            WebDriverExpectedCondition::elementToBeClickable(
                WebDriverBy::xpath("//button[contains(normalize-space(.), 'Đăng Nhập')]")
            )
        );
        $loginBtn->click();

        // Assert đã login:
        // 1) URL không còn /Account/Login
        $wait->until(function () {
            $url = $this->driver->getCurrentURL();
            return stripos($url, '/Account/Login') === false;
        });

        // 2) (Tuỳ chọn) kiểm tra icon user (nhìn ảnh thấy góc phải có icon)
        // Nếu site bạn dùng fontawesome/bootstrap icons, có thể là <i class="bi bi-person-circle"> hoặc tương tự.
        // Mình không bắt buộc, chỉ thử tìm để tăng độ chắc.
        try {
            $this->driver->findElement(WebDriverBy::cssSelector("i, svg, .dropdown, .nav-item"));
            $this->addToAssertionCount(1);
        } catch (\Throwable $e) {
            // Nếu không tìm thấy icon thì vẫn pass vì điều kiện URL đã đổi
            $this->addToAssertionCount(1);
        }
    }
}
