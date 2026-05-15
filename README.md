## Как запустить

```bash
cp .env.example .env
docker-compose up --build -d
docker-compose exec app php artisan migrate
```


---

## Запуск тестов

```bash
docker-compose exec app php artisan test
```

---

## Документация API

### Swagger UI

Доступен по адресу `http://localhost:8000/api/documentation` после выполнения:

```bash
docker-compose exec app php artisan l5-swagger:generate
```

### Postman

Импортируйте `docs/postman_collection.json` в Postman. Установите переменную `base_url` равной `http://localhost:8000/api/v1`.

---
