(function () {
    function postUrlEncoded(url, params) {
        return fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: params.toString()
        }).then(function (res) {
            if (!res.ok) {
                throw new Error('request_failed');
            }
            return res.json();
        });
    }

    function postFormData(url, body) {
        return fetch(url, {
            method: 'POST',
            body: body
        }).then(function (res) {
            if (!res.ok) {
                throw new Error('request_failed');
            }
            return res.json();
        });
    }

    window.ChatApi = {
        postUrlEncoded: postUrlEncoded,
        postFormData: postFormData
    };
})();
