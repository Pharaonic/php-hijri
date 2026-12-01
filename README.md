<p align="center"><a href="https://pharaonic.dev/packages/php/hijri" target="_blank"><img src="https://raw.githubusercontent.com/Pharaonic/php-hijri/develop/docs/cover.webp"></a></p>

<p align="center">
  <a href="https://php.net" target="_blank"><img src="https://img.shields.io/static/v1?label=PHP&message=8.1&color=blue&style=flat-square" alt="PHP Version : 8.1"></a>
  <img src="https://img.shields.io/static/v1?label=License&message=MIT&color=brightgreen&style=flat-square" alt="License">
  <img src="https://github.com/Pharaonic/php-hijri/actions/workflows/build.yml/badge.svg?branch=8.1.x" alt="Build">
  <br>
  <a href="https://packagist.org/packages/pharaonic/php-hijri" target="_blank"><img src="https://img.shields.io/static/v1?label=Packagist&message=pharaonic/php-hijri&color=blue&logo=packagist&logoColor=white" alt="Source"></a>
  <a href="https://packagist.org/packages/pharaonic/php-hijri" target="_blank"><img src="https://poser.pugx.org/pharaonic/php-hijri/v" alt="Packagist Version"></a>
  <a href="https://packagist.org/packages/pharaonic/php-hijri" target="_blank"><img src="https://poser.pugx.org/pharaonic/php-hijri/downloads" alt="Packagist Downloads"></a>
</p>

<h3 align="center">Hijri (Islamic) dates for PHP, powered by Carbon.</h3>
<br>

## Installation

```bash
composer require pharaonic/php-hijri
```

## Usage

```php
use Carbon\Carbon;
use Pharaonic\Hijri\HijriCarbon;

Carbon::mixin(HijriCarbon::class);

$hijri = Carbon::parse('2024-03-11')->toHijri();

$hijri->isoFormat('D MMMM YYYY');               // "1 Ramadan 1445"
Carbon::fromHijri(1445, 10, 1)->toDateString(); // "2024-04-10"
```

## Documentation

Full documentation: [PHP Hijri Documentation](https://pharaonic.dev/packages/php/hijri).

## Support & Security

See [SUPPORT.md](SUPPORT.md) and [SECURITY.md](SECURITY.md). Contributions are welcome; see [CONTRIBUTING.md](CONTRIBUTING.md).

## License

MIT. See [LICENSE](LICENSE).
