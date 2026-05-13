(function () {
    var lastRouteSignature = "";
    var lastFeedbackSignature = "";

    function findHeadingText() {
        var headingNode = document.querySelector("h1, h2, [role='heading']");
        return headingNode && headingNode.textContent ? headingNode.textContent.trim() : "";
    }

    function postToParent(type, extra) {
        if (!window.parent || window.parent === window) {
            return;
        }
        var payload = Object.assign({
            source: "aits-oatutor",
            type: type,
            hash: window.location.hash || "#/",
            title: document.title || "OATutor",
            heading: findHeadingText()
        }, extra || {});
        window.parent.postMessage(payload, "*");
    }

    function publishRoute() {
        var signature = (window.location.hash || "#/") + "|" + findHeadingText();
        if (signature === lastRouteSignature) {
            return;
        }
        lastRouteSignature = signature;
        postToParent("route");
    }

    function labelFromNode(node) {
        if (!node) {
            return "";
        }
        var text = "";
        if (node.getAttribute) {
            text = node.getAttribute("aria-label") || node.getAttribute("title") || "";
        }
        if (!text && node.textContent) {
            text = node.textContent.trim();
        }
        return (text || "").replace(/\s+/g, " ").slice(0, 160);
    }

    function handleClick(event) {
        var target = event.target && event.target.closest ? event.target.closest("button, a, [role='button'], input[type='submit']") : null;
        if (!target) {
            return;
        }
        var label = labelFromNode(target);
        var lower = label.toLowerCase();
        var kind = "button_click";
        if (lower.indexOf("hint") !== -1 || lower.indexOf("help") !== -1) {
            kind = "hint_click";
        } else if (lower.indexOf("submit") !== -1 || lower.indexOf("check") !== -1 || lower.indexOf("answer") !== -1) {
            kind = "answer_submit";
        } else if (lower.indexOf("next") !== -1 || lower.indexOf("continue") !== -1) {
            kind = "next_step";
        }
        postToParent(kind, { label: label });
    }

    function handleChange(event) {
        var target = event.target;
        if (!target) {
            return;
        }
        if (!/^(INPUT|TEXTAREA|SELECT)$/.test(target.tagName)) {
            return;
        }
        var value = "";
        if (target.type === "radio" || target.type === "checkbox") {
            if (target.checked) {
                value = target.value || "checked";
            }
        } else {
            value = (target.value || "").toString().slice(0, 120);
        }
        postToParent("input_change", {
            label: labelFromNode(target),
            value: value
        });
    }

    function scanFeedback() {
        var text = document.body ? document.body.innerText || "" : "";
        var lowered = text.toLowerCase();
        var marker = "";
        if (lowered.indexOf("correct") !== -1) {
            marker = "correct";
        } else if (lowered.indexOf("incorrect") !== -1 || lowered.indexOf("try again") !== -1) {
            marker = "incorrect";
        } else if (lowered.indexOf("hint") !== -1 && lowered.indexOf("show") !== -1) {
            marker = "hint";
        }
        if (!marker) {
            return;
        }
        var signature = (window.location.hash || "#/") + "|" + marker + "|" + findHeadingText();
        if (signature === lastFeedbackSignature) {
            return;
        }
        lastFeedbackSignature = signature;
        postToParent("feedback_signal", { label: marker });
    }

    var observer = new MutationObserver(function () {
        publishRoute();
        scanFeedback();
    });

    window.addEventListener("hashchange", publishRoute);
    window.addEventListener("load", function () {
        publishRoute();
        scanFeedback();
        document.addEventListener("click", handleClick, true);
        document.addEventListener("change", handleChange, true);
        if (document.body) {
            observer.observe(document.body, { childList: true, subtree: true, characterData: true });
        }
        setInterval(function () {
            publishRoute();
            scanFeedback();
        }, 4000);
    });
})();
