#  OllamaProxy

Transparent reverse‑proxy in PHP that works (and also handles streaming!) 

Mainly developed to have an easy way to work with the Ollama API from applications over HTTPS. 

Even in your local network, configuring Ollama to work over HTTPS, is not a very "straight-forward" task, and working 
under insecure HTTP connections, minimizes some tooling capabilities (such as scrapers or web searches) or prevents you 
from calling thirdparty APIs that will require HTTPS. 

With this proxy, you can work with the Ollama API just as you were doing, simply by changing the URLs you are calling:

    https://your‑domain.com/OllamaProxy.php?url=http://192.168.1.135:11434/api/chat
    
As you can see, you can use any of the official Ollama endpoints, appending the URL to the placeholder:

    https://your‑domain.com/OllamaProxy.php?url={{OLLAMA_ENDPOINT_URL}}

## Requisites

- Any server that supports PHP


## Usage:
 
1. Place this file (e.g. OllamaProxy.php) in a PHP enabled server.
2. When calling Ollama API, prefix the URL of the proxy like so:
 
        https://your‑domain.com/OllamaProxy.php?url=http://192.168.1.135:11434/api/chat
 
    Basically, put the original Ollama endpoint URL you need after this placeholder:
 
        https://your‑domain.com/OllamaProxy.php?url=
 
3. Example call in CLI curl:
 
    ```curl
    curl -X POST -H "Content-Type: application/json" \
    -d '{"model":"llama3","messages":[{"role":"user","content":"Hi"}]}' \
    "https://your‑domain.com/OllamaProxy.php?url=http://192.168.1.135:11434/api/chat"
    ```

### Considerations

Do not use this in production environments, or at least do not expose it "as is", add an additional layer of security 
as you require, or go with more robust libs.




