# Carz REST API Provider

# Produção (compacto, rápido)
/wp-json/carz-api/v1/vehicles

# Debug (formatado, legível)  
/wp-json/carz-api/v1/vehicles?pretty

Plugin WordPress que **cria endpoints REST API** para listar todos os veículos (Custom Post Type `cpt_cars`) com suas informações completas via **método GET**.

## 📋 Descrição

Este plugin foi desenvolvido para o tema **carz – Car Dealer, Shop & Repair WordPress Theme** e permite que você exponha todos os dados dos veículos cadastrados através de uma **API REST**. Quando os endpoints são acessados via método **GET**, retorna um JSON completo com todas as informações de cada veículo.

### ✨ Funcionalidades

- ✅ **API REST Padrão do WordPress**: Endpoints registrados no namespace `carz-api/v1`
- ✅ **Endpoint Personalizado**: Defina seu próprio endpoint (ex: `api/veiculos`)
- ✅ **Método GET**: Todos os endpoints suportam GET para listagem
- ✅ **Autenticação Opcional**: Proteja seus endpoints com API Key
- ✅ **Gerador de API Key**: Gere chaves seguras (64 caracteres) com um clique
- ✅ **Status Visual**: Coluna na lista de carros mostrando disponibilidade na API
- ✅ **CORS Habilitado**: Suporte para requisições cross-origin
- ✅ **Dados Completos**: Retorna 30+ campos de informação por veículo
- ✅ **Interface Amigável**: Página de configurações com exemplos de uso

## 📦 Instalação

1. Faça upload da pasta `carztheme-apirest` para `/wp-content/plugins/`
2. Ative o plugin através do menu '**Plugins**' no WordPress
3. Acesse **Configurações > API Rest Carz** para configurar

## 💻 Requisitos

- ✅ WordPress 5.0 ou superior
- ✅ PHP 7.0 ou superior
- ✅ TRX Addons plugin ativo
- ✅ Custom Post Type `cpt_cars` configurado

## ⚙️ Configuração

### 1️⃣ Endpoints Disponíveis

#### 🔹 API REST Padrão do WordPress:

**Listar todos os veículos:**
```
GET /wp-json/carz-api/v1/vehicles
```

**Obter veículo específico:**
```
GET /wp-json/carz-api/v1/vehicles/{id}
```

#### 🔹 Endpoint Personalizado (opcional):

Você pode definir um endpoint personalizado em **Configurações > API Rest Carz**.

**Exemplo:** Se você definir `api/veiculos`:

**Listar todos os veículos:**
```
GET /api/veiculos
```

**Obter veículo específico:**
```
GET /api/veiculos/{id}
```

### 2️⃣ Configurar Endpoint Personalizado

1. Acesse **Configurações > API REST**
2. No campo **"Endpoint Personalizado"**, digite o caminho (ex: `api/veiculos`)
3. Clique em **Salvar Configurações**
4. Clique em **Atualizar Permalinks**
5. Teste o endpoint clicando no botão **"Testar"**

### 3️⃣ Configurar Autenticação (Opcional)

1. Marque a opção **"Requer Autenticação"**
2. Clique em **"Gerar API Key"** para criar uma chave segura
3. Clique em **Salvar Configurações**
4. Use a API Key nas suas requisições (veja exemplos abaixo)

## 🚀 Como Usar a API

### Exemplo 1: JavaScript (Fetch) - Sem Autenticação

```javascript
fetch('https://seusite.com/wp-json/carz-api/v1/vehicles')
    .then(response => response.json())
    .then(data => {
        console.log(`Total de veículos: ${data.total}`);
        data.data.forEach(vehicle => {
            console.log(`${vehicle.title} - ${vehicle.prices.price}`);
        });
    });
```

### Exemplo 2: JavaScript - Com API Key no Header (Recomendado)

```javascript
fetch('https://seusite.com/wp-json/carz-api/v1/vehicles', {
    headers: {
        'X-API-Key': 'carz_1234567890abcdef...'
    }
})
    .then(response => response.json())
    .then(data => {
        console.log(data);
    });
```

### Exemplo 3: JavaScript - Com API Key na URL

```javascript
const apiKey = 'carz_1234567890abcdef...';
fetch(`https://seusite.com/api/veiculos?api_key=${apiKey}`)
    .then(response => response.json())
    .then(data => {
        console.log(data);
    });
```

### Exemplo 4: PHP (cURL)

```php
$ch = curl_init('https://seusite.com/wp-json/carz-api/v1/vehicles');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'X-API-Key: carz_1234567890abcdef...'
]);

$response = curl_exec($ch);
$data = json_decode($response, true);
curl_close($ch);

foreach ($data['data'] as $vehicle) {
    echo $vehicle['title'] . ' - ' . $vehicle['prices']['price'] . PHP_EOL;
}
```

### Exemplo 5: PHP (wp_remote_get)

```php
$response = wp_remote_get('https://seusite.com/wp-json/carz-api/v1/vehicles', [
    'headers' => [
        'X-API-Key' => 'carz_1234567890abcdef...'
    ]
]);

if (!is_wp_error($response)) {
    $body = wp_remote_retrieve_body($response);
    $data = json_decode($body, true);
    
    echo 'Total: ' . $data['total'];
}
```

### Exemplo 6: Python

```python
import requests

headers = {'X-API-Key': 'carz_1234567890abcdef...'}
response = requests.get(
    'https://seusite.com/wp-json/carz-api/v1/vehicles',
    headers=headers
)

data = response.json()
print(f"Total: {data['total']}")

for vehicle in data['data']:
    print(f"{vehicle['title']} - {vehicle['prices']['price']}")
```

### Exemplo 7: jQuery/AJAX

```javascript
$.ajax({
    url: 'https://seusite.com/wp-json/carz-api/v1/vehicles',
    method: 'GET',
    headers: {
        'X-API-Key': 'carz_1234567890abcdef...'
    },
    success: function(data) {
        console.log('Total:', data.total);
        $.each(data.data, function(i, vehicle) {
            console.log(vehicle.title, vehicle.prices.price);
        });
    }
});
```

## � Como Usar com n8n

### 1. HTTP Request Node (Sem Autenticação)

Configure o nó **HTTP Request**:

- **Method:** `GET`
- **URL:** `https://seusite.com/wp-json/carz-api/v1/vehicles`
- **Authentication:** `None`
- **Response Format:** `JSON`

### 2. HTTP Request Node (Com API Key)

Configure o nó **HTTP Request**:

1. **Method:** `GET`
2. **URL:** `https://seusite.com/wp-json/carz-api/v1/vehicles`
3. **Authentication:** Clique em "Add Credential"
4. Escolha **Header Auth**
5. Configure as credenciais:
   - **Name:** `X-API-Key`
   - **Value:** `carz_1234567890abcdef...` (sua API Key)
6. **Response Format:** `JSON`

### 3. Processar Cada Veículo Individualmente

Adicione um nó **Split Out** após o HTTP Request:

- **Field to Split Out:** `data`
- Isso criará um item separado para cada veículo
- Cada veículo terá seu próprio JSON

### 4. Mapear Campos com Set Node

Adicione um nó **Set** para extrair os campos desejados:

```
Campo            | Expressão
-----------------|----------------------------------
title            | {{ $json.title }}
price            | {{ $json.prices.price }}
year             | {{ $json.specifications.year }}
fuel             | {{ $json.specifications.fuel }}
transmission     | {{ $json.specifications.transmission }}
mileage          | {{ $json.specifications.mileage }}
url              | {{ $json.url }}
image            | {{ $json.featured_image.url }}
```

### 5. Exemplo de Workflow Completo

```
[HTTP Request] 
  ↓ GET https://seusite.com/wp-json/carz-api/v1/vehicles
  ↓ Header: X-API-Key = sua-chave
  ↓
[Split Out] 
  ↓ Field: data
  ↓ (Cria um item para cada veículo)
  ↓
[Set] 
  ↓ Mapeia campos desejados
  ↓
[Google Sheets / Airtable / Webhook]
  ↓ Envia dados para destino
```

### 6. Filtrar Veículos no n8n

Use o nó **Filter** para processar apenas veículos específicos:

```javascript
// Apenas carros a partir de 2020
{{ $json.specifications.year >= 2020 }}

// Apenas com preço menor que 100000
{{ parseInt($json.prices.price) < 100000 }}

// Apenas Porsche
{{ $json.taxonomies.maker[0].name === "Porsche" }}
```

### 7. Webhook Trigger para Atualizações Automáticas

Configure um webhook no n8n para executar o workflow periodicamente:

1. Adicione um nó **Schedule Trigger**
2. Configure para executar a cada hora/dia
3. O workflow buscará automaticamente os veículos atualizados

## �📊 Estrutura de Resposta

### ✅ Sucesso (200 OK)

**Formato:** Array de objetos JSON (cada objeto = um veículo)

```json
[
  {
    "id": 123,
    "title": "Ferrari F8 Tributo",
    "description": "Descrição completa...",
    "excerpt": "Resumo...",
    "slug": "ferrari-f8-tributo",
    "status": "publish",
    "date": "2024-01-15 10:30:00",
    "modified": "2024-01-20 15:45:00",
    "url": "https://seusite.com/cars/ferrari-f8-tributo",
    "featured_image": {
      "id": 456,
      "url": "https://seusite.com/wp-content/uploads/ferrari.jpg",
      "sizes": {
        "thumbnail": "...",
        "medium": "...",
        "large": "...",
        "full": "..."
      }
    },
    "gallery": [...],
    "prices": {
      "price": "1500000",
      "price2": "",
      "price_prefix": "R$",
      "price2_prefix": ""
    },
    "taxonomies": {
      "maker": [{
        "id": 10,
        "name": "Ferrari",
        "slug": "ferrari"
      }],
      "type": [...],
      "status": [...]
    },
    "specifications": {
      "model": "F8 Tributo",
      "year": "2024",
      "mileage": "0",
      "fuel": "Gasolina",
      "engine_size": "3.9",
      "engine_type": "V8 Turbo",
      "power": "720 cv",
        "transmission": "Automática",
        "drive": "Tração traseira",
        "doors": "2",
        "seats": "2",
        "exterior_color": "Rosso Corsa",
        "interior_color": "Preto",
        "condition": "Novo",
        "vin": "ZFF93VLA0L0123456",
        "registration_date": "2024-01-15"
      },
      "location": {
        "city": "São Paulo",
        "country": "Brasil",
        "address": "Av. Paulista, 1000",
        "location": "-23.5505,-46.6333"
      },
      "features": [
        "Ar condicionado",
        "Direção elétrica",
        "Freios ABS",
        "Airbag"
      ],
      "agent": {
        "name": "João Silva",
        "email": "joao@exemplo.com",
        "phone": "+55 11 99999-9999"
      },
      "video": {
        "url": "https://youtube.com/watch?v=...",
        "embed": "<iframe>...</iframe>"
      }
    },
    {
      "id": 124,
      "title": "Porsche 911",
      ...
    }
]
```

**💡 Importante:** A API retorna um **array direto** onde cada item é um veículo completo. No n8n, cada objeto deste array será processado automaticamente como um item separado.

### ❌ Erro de Autenticação (401)

```json
{
  "error": "API Key inválida ou ausente."
}
```

### ⚠️ Veículo Não Encontrado (404)

```json
{
  "error": "Veículo não encontrado."
}
```

## 🎨 Formato do JSON

### Modo Compacto (Padrão)
Por padrão, o JSON é retornado em uma única linha (compacto) para melhor performance:

```
GET /wp-json/carz-api/v1/vehicles
```

### Modo Pretty Print (Legível)
Adicione `?pretty` na URL para formatação legível (desenvolvimento/debug):

```
GET /wp-json/carz-api/v1/vehicles?pretty
```

Isso retorna o JSON formatado com indentação para fácil leitura.

## 📋 Campos de Dados

Cada veículo contém:

### 🔹 Dados Básicos
- `id`, `title`, `description`, `excerpt`
- `slug`, `status`, `date`, `modified`, `url`

### 🔹 Imagens
- `featured_image` - Imagem destacada (com 4 tamanhos)
- `gallery` - Array de imagens (com 4 tamanhos cada)

### 🔹 Preços
- `prices.price` / `price2`
- `prices.price_prefix` / `price2_prefix`

### 🔹 Taxonomias
- `taxonomies.maker` - Fabricante(s)
- `taxonomies.type` - Tipo(s)
- `taxonomies.status` - Status

### 🔹 Especificações (17 campos)
- Modelo, Ano, Quilometragem
- Combustível, Motor, Potência
- Transmissão, Tração, Portas, Assentos
- Cores, Condição, VIN, Data de registro

### 🔹 Localização
- Cidade, País, Endereço, Coordenadas

### 🔹 Outros
- `features` - Características/equipamentos
- `agent` - Dados do vendedor
- `video` - URLs de vídeo

## 🔐 Segurança

### Autenticação com API Key

A API Key pode ser enviada de **2 formas**:

1. **No header HTTP** (Recomendado):
```
X-API-Key: carz_1234567890abcdef...
```

2. **Na query string**:
```
?api_key=carz_1234567890abcdef...
```

### ⚡ Recomendações

- ✅ Use **HTTPS** em produção
- ✅ Mantenha sua **API Key** em segredo
- ✅ **Regenere** a chave periodicamente
- ✅ Habilite autenticação se os dados forem sensíveis
- ✅ Prefira autenticação por **header** em vez de query string

## 🐛 Troubleshooting

### ❌ Endpoint personalizado retorna 404

1. Salve as configurações novamente
2. Clique em **"Atualizar Permalinks"**
3. Verifique se não há conflito com outras regras de rewrite
4. Teste o endpoint padrão do WordPress: `/wp-json/carz-api/v1/vehicles`

### ❌ API retorna erro 401

- Verifique se a autenticação está habilitada
- Confirme se a API Key está correta
- Teste com o header `X-API-Key` em vez de query string

### ❌ Não aparecem todos os veículos

- Verifique se os posts estão com status **"publish"**
- Confirme se o CPT `cpt_cars` está registrado
- Teste acessando o endpoint diretamente no navegador

### ❌ Erro "TRX Addons não encontrado"

- Instale e ative o **TRX Addons**
- Verifique se o Custom Post Type de Carros está habilitado no TRX Addons

### ❌ Endpoint não está funcionando

1. Desative e reative o plugin
2. Vá em **Configurações > Permalinks** e clique em "Salvar"
3. Limpe o cache do site (se houver)
4. Teste o endpoint padrão do WordPress primeiro

## 📝 Changelog

### 2.0.0 (Atual)
- ✨ Reescrita completa do plugin
- ✨ Foco em API Provider (GET) em vez de sincronização externa
- ✨ Adicionado suporte a endpoint personalizado
- ✨ Adicionado gerador seguro de API Key (64 caracteres)
- ✨ Adicionado suporte GET para listagem
- ✨ Melhorias na interface administrativa
- ✨ Botões de teste de endpoints integrados
- ✨ Documentação completa na página de configurações
- ✨ CORS habilitado para requisições cross-origin
- ✨ Coluna de status na lista de carros

### 1.0.0
- Versão inicial (sincronização externa)

## 📞 Suporte

Para suporte, abra uma issue no repositório ou entre em contato.

## 📄 Licença

GPL v2 ou posterior.

---

**Desenvolvido para o tema Carz** 🚗

